<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ZipArchive;

class ProductImportService
{
    protected $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    /**
     * Generate CSV template string for Excel
     */
    public function generateTemplateCsv(): string
    {
        $headers = [
            'Product Name',
            'Category',
            'Unit',
            'Purchase Price',
            'Selling Price',
            'Initial Stock',
            'Minimum Stock',
            'Description',
        ];

        $samples = [
            ['Chef Cooking Oil 5 Liter', 'Food & Groceries', 'bottle', '1100.00', '1250.00', '40', '10', 'Pure sunflower cooking oil'],
            ['Magna White Teff 25kg', 'Spices & Grains', 'piece', '2600.00', '2850.00', '25', '5', 'Grade-A cleaned white teff sack'],
            ['Coca-Cola 300ml Glass', 'Beverages', 'bottle', '26.00', '35.00', '120', '24', 'Returnable glass bottle'],
            ['Sugar White 1kg', 'Food & Groceries', 'kilogram', '120.00', '140.00', '100', '20', 'Refined sugar'],
            ['Sunlight Washing Powder 500g', 'Cleaning & Household', 'packet', '95.00', '120.00', '50', '15', 'Lemon fragrance detergent'],
        ];

        $output = fopen('php://temp', 'r+');
        // Add UTF-8 BOM so Excel opens Ethiopian characters correctly
        fputs($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers);

        foreach ($samples as $row) {
            fputcsv($output, $row);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    /**
     * Parse uploaded file (.xlsx or .csv)
     */
    public function parseFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'csv' || $extension === 'txt') {
            return $this->parseCsv($file->getRealPath());
        } elseif ($extension === 'xlsx') {
            return $this->parseXlsx($file->getRealPath());
        }

        throw new \Exception("Unsupported file format. Please upload an Excel (.xlsx) or CSV (.csv) file.");
    }

    /**
     * Parse CSV file
     */
    protected function parseCsv(string $path): array
    {
        $rows = [];
        if (($handle = fopen($path, 'r')) !== false) {
            // Check BOM
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            while (($data = fgetcsv($handle, 2000, ",")) !== false) {
                // If only 1 item and has semicolon, re-parse with semicolon
                if (count($data) === 1 && strpos($data[0], ';') !== false) {
                    $data = str_getcsv($data[0], ';');
                }
                $rows[] = $data;
            }
            fclose($handle);
        }

        return $rows;
    }

    /**
     * Parse XLSX file using pure PHP ZipArchive and SimpleXML
     */
    protected function parseXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \Exception("Could not open Excel .xlsx archive.");
        }

        // 1. Read shared strings
        $sharedStrings = [];
        if (($index = $zip->locateName('xl/sharedStrings.xml')) !== false) {
            $xmlString = $zip->getFromIndex($index);
            $xml = simplexml_load_string($xmlString);
            foreach ($xml->si as $si) {
                $sharedStrings[] = (string) ($si->t ?? $si->r->t ?? '');
            }
        }

        // 2. Read worksheet
        $sheetXmlString = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (!$sheetXmlString) {
            $zip->close();
            throw new \Exception("Could not find worksheet inside Excel file.");
        }

        $sheetXml = simplexml_load_string($sheetXmlString);
        $rows = [];

        foreach ($sheetXml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $type = (string) $cell['t'];
                $val = (string) $cell->v;

                if ($type === 's' && isset($sharedStrings[(int) $val])) {
                    $rowData[] = $sharedStrings[(int) $val];
                } else {
                    $rowData[] = $val;
                }
            }
            $rows[] = $rowData;
        }

        $zip->close();
        return $rows;
    }

    /**
     * Validate and preview imported records
     */
    public function validateAndPreview(array $rawRows): array
    {
        if (empty($rawRows)) {
            return [
                'success' => false,
                'message' => 'Uploaded spreadsheet is empty.',
                'rows' => [],
                'stats' => ['total' => 0, 'valid' => 0, 'duplicates' => 0, 'errors' => 0],
            ];
        }

        // Find header row
        $headers = array_shift($rawRows);
        $headerMap = [];
        foreach ($headers as $idx => $colName) {
            $norm = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $colName)));
            $headerMap[$norm] = $idx;
        }

        // Validate required columns
        $requiredCols = ['productname', 'category', 'unit', 'purchaseprice', 'sellingprice'];
        foreach ($requiredCols as $req) {
            if (!isset($headerMap[$req])) {
                return [
                    'success' => false,
                    'message' => "Spreadsheet is missing required column: '{$req}'. Please use our template.",
                    'rows' => [],
                    'stats' => ['total' => 0, 'valid' => 0, 'duplicates' => 0, 'errors' => 0],
                ];
            }
        }

        $nameIdx = $headerMap['productname'];
        $catIdx = $headerMap['category'];
        $unitIdx = $headerMap['unit'];
        $costIdx = $headerMap['purchaseprice'];
        $sellIdx = $headerMap['sellingprice'];
        $stockIdx = $headerMap['initialstock'] ?? null;
        $minIdx = $headerMap['minimumstock'] ?? null;
        $descIdx = $headerMap['description'] ?? null;

        $existingNormalizedNames = Product::pluck('normalized_name')->flip()->toArray();
        $seenInFile = [];

        $processedRows = [];
        $validCount = 0;
        $duplicateCount = 0;
        $errorCount = 0;

        foreach ($rawRows as $rowNumber => $row) {
            // Skip completely empty rows
            if (empty(array_filter($row, fn($v) => trim($v) !== ''))) {
                continue;
            }

            $name = trim($row[$nameIdx] ?? '');
            $category = trim($row[$catIdx] ?? 'General');
            $unit = trim($row[$unitIdx] ?? 'piece');
            $cost = trim($row[$costIdx] ?? '');
            $sell = trim($row[$sellIdx] ?? '');
            $stock = $stockIdx !== null ? trim($row[$stockIdx] ?? '0') : '0';
            $minStock = $minIdx !== null ? trim($row[$minIdx] ?? '5') : '5';
            $desc = $descIdx !== null ? trim($row[$descIdx] ?? '') : '';

            $errors = [];
            $status = 'valid';

            if (empty($name)) {
                $errors[] = 'Product name is required';
            }

            if (!is_numeric($cost) || (float) $cost < 0) {
                $errors[] = 'Invalid purchase price';
            }

            if (!is_numeric($sell) || (float) $sell < 0) {
                $errors[] = 'Invalid selling price';
            }

            if (!is_numeric($stock) || (float) $stock < 0) {
                $errors[] = 'Invalid initial stock';
            }

            if (!is_numeric($minStock) || (float) $minStock < 0) {
                $errors[] = 'Invalid minimum stock';
            }

            $normalizedName = Product::normalizeName($name);

            // Duplicate checks
            if (isset($existingNormalizedNames[$normalizedName])) {
                $status = 'duplicate';
                $errors[] = "Already exists in database catalog";
            } elseif (isset($seenInFile[$normalizedName])) {
                $status = 'duplicate';
                $errors[] = "Repeated multiple times inside uploaded file";
            } else {
                $seenInFile[$normalizedName] = true;
            }

            if (!empty($errors) && $status !== 'duplicate') {
                $status = 'error';
            }

            if ($status === 'valid') {
                $validCount++;
            } elseif ($status === 'duplicate') {
                $duplicateCount++;
            } else {
                $errorCount++;
            }

            $processedRows[] = [
                'row_number' => $rowNumber + 2, // header was row 1
                'name' => $name,
                'normalized_name' => $normalizedName,
                'category' => $category,
                'unit' => $unit,
                'purchase_price' => (float) $cost,
                'selling_price' => (float) $sell,
                'initial_stock' => (float) $stock,
                'min_stock' => (float) $minStock,
                'description' => $desc,
                'status' => $status,
                'errors' => $errors,
            ];
        }

        return [
            'success' => true,
            'message' => 'File successfully parsed and validated.',
            'rows' => $processedRows,
            'stats' => [
                'total' => count($processedRows),
                'valid' => $validCount,
                'duplicates' => $duplicateCount,
                'errors' => $errorCount,
            ],
        ];
    }

    /**
     * Commit valid previewed rows into the database
     */
    public function commitImport(array $rows, int $userId): array
    {
        $importedCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($rows, $userId, &$importedCount, &$skippedCount) {
            $categoriesCache = Category::all()->keyBy(fn($c) => strtolower(trim($c->name)));
            $unitsCache = Unit::all()->keyBy(fn($u) => strtolower(trim($u->name)));
            $unitSymbolsCache = Unit::all()->keyBy(fn($u) => strtolower(trim($u->symbol)));

            $defaultUnit = Unit::firstOrCreate(
                ['name' => 'piece'],
                ['symbol' => 'pcs', 'allow_decimals' => false]
            );

            foreach ($rows as $item) {
                if ($item['status'] !== 'valid') {
                    $skippedCount++;
                    continue;
                }

                $catName = trim($item['category'] ?? 'General');
                $catKey = strtolower($catName);

                if (!isset($categoriesCache[$catKey])) {
                    $category = Category::create([
                        'name' => $catName,
                        'slug' => Str::slug($catName),
                        'is_active' => true,
                    ]);
                    $categoriesCache[$catKey] = $category;
                } else {
                    $category = $categoriesCache[$catKey];
                }

                $unitName = strtolower(trim($item['unit'] ?? 'piece'));
                if (isset($unitsCache[$unitName])) {
                    $unit = $unitsCache[$unitName];
                } elseif (isset($unitSymbolsCache[$unitName])) {
                    $unit = $unitSymbolsCache[$unitName];
                } else {
                    $unit = $defaultUnit;
                }

                $normalizedName = Product::normalizeName($item['name']);

                // Final safety check against duplicates
                if (Product::where('normalized_name', $normalizedName)->exists()) {
                    $skippedCount++;
                    continue;
                }

                $initialStock = (float) ($item['initial_stock'] ?? 0);

                $product = Product::create([
                    'name' => trim($item['name']),
                    'normalized_name' => $normalizedName,
                    'category_id' => $category->id,
                    'unit_id' => $unit->id,
                    'purchase_price' => $item['purchase_price'],
                    'selling_price' => $item['selling_price'],
                    'stock_quantity' => 0.000,
                    'min_stock' => $item['min_stock'] ?? 5.0,
                    'description' => $item['description'] ?? null,
                    'is_active' => true,
                ]);

                if ($initialStock > 0) {
                    $this->stockService->recordMovement(
                        $product,
                        'initial_stock',
                        $initialStock,
                        'Initial stock from Excel notebook digitization import',
                        null,
                        null,
                        $userId
                    );
                }

                $importedCount++;
            }

            AuditLog::log(
                'excel_import',
                "Bulk imported {$importedCount} products from Excel spreadsheet (skipped {$skippedCount} duplicates/invalid).",
                null,
                null,
                ['imported' => $importedCount, 'skipped' => $skippedCount]
            );
        });

        return [
            'imported' => $importedCount,
            'skipped' => $skippedCount,
        ];
    }
}
