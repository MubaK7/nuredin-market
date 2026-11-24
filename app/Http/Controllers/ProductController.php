<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    protected $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    public function index(Request $request)
    {
        $query = Product::with(['category', 'unit'])->orderBy('name');

        if ($request->filled('search')) {
            $search = strtolower(trim($request->search));
            $query->where('normalized_name', 'like', "%{$search}%");
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->get('filter') === 'low_stock') {
            $query->whereColumn('stock_quantity', '<=', 'min_stock');
        } elseif ($request->get('filter') === 'out_of_stock') {
            $query->where('stock_quantity', '<=', 0);
        } elseif ($request->get('filter') === 'inactive') {
            $query->where('is_active', false);
        }

        $products = $query->paginate(20)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $units = Unit::all();

        return view('products.create', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $normalizedName = Product::normalizeName($validated['name']);

        // Prevent accidental duplicate products
        if (Product::where('normalized_name', $normalizedName)->exists()) {
            return back()->withInput()->withErrors([
                'name' => "A product named '{$validated['name']}' already exists in the catalog.",
            ]);
        }

        $initialStock = (float) ($validated['stock_quantity'] ?? 0);

        $product = DB::transaction(function () use ($validated, $normalizedName, $initialStock) {
            $prod = Product::create([
                'name' => trim($validated['name']),
                'normalized_name' => $normalizedName,
                'category_id' => $validated['category_id'],
                'unit_id' => $validated['unit_id'],
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'stock_quantity' => 0.000,
                'min_stock' => $validated['min_stock'] ?? 5.0,
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            if ($initialStock > 0) {
                $this->stockService->recordMovement(
                    $prod,
                    'initial_stock',
                    $initialStock,
                    'Initial stock on product creation'
                );
            }

            AuditLog::log('create', "Created product {$prod->name} with initial stock {$initialStock}", $prod);

            return $prod;
        });

        return redirect()->route('products.index')->with('success', "Product '{$product->name}' created successfully.");
    }

    public function edit(Product $product)
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $units = Unit::all();

        return view('products.edit', compact('product', 'categories', 'units'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $normalizedName = Product::normalizeName($validated['name']);

        // Check duplicate name on other products
        $duplicateExists = Product::where('normalized_name', $normalizedName)
            ->where('id', '!=', $product->id)
            ->exists();

        if ($duplicateExists) {
            return back()->withInput()->withErrors([
                'name' => "Another product with the name '{$validated['name']}' already exists.",
            ]);
        }

        // Track price changes in audit log
        $oldSelling = (float) $product->selling_price;
        $newSelling = (float) $validated['selling_price'];
        $oldCost = (float) $product->purchase_price;
        $newCost = (float) $validated['purchase_price'];

        $priceChanged = ($oldSelling !== $newSelling || $oldCost !== $newCost);

        DB::transaction(function () use ($product, $validated, $normalizedName, $priceChanged, $oldSelling, $newSelling, $oldCost, $newCost) {
            $product->update([
                'name' => trim($validated['name']),
                'normalized_name' => $normalizedName,
                'category_id' => $validated['category_id'],
                'unit_id' => $validated['unit_id'],
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'min_stock' => $validated['min_stock'] ?? 5.0,
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? $product->is_active,
            ]);

            if ($priceChanged) {
                AuditLog::log(
                    'price_change',
                    "Price updated for {$product->name}: Selling ETB {$oldSelling} -> ETB {$newSelling}, Cost ETB {$oldCost} -> ETB {$newCost}",
                    $product,
                    ['selling_price' => $oldSelling, 'purchase_price' => $oldCost],
                    ['selling_price' => $newSelling, 'purchase_price' => $newCost]
                );
            } else {
                AuditLog::log('update', "Updated product {$product->name}", $product);
            }
        });

        return redirect()->route('products.index')->with('success', "Product '{$product->name}' updated successfully.");
    }

    public function destroy(Product $product)
    {
        // Safe deletion check:
        $hasSales = $product->saleItems()->exists();
        $hasPurchases = $product->purchaseItems()->exists();

        if ($hasSales || $hasPurchases) {
            // Cannot hard delete because historical receipts and financial COGS depend on this row
            $product->update(['is_active' => false]);

            AuditLog::log(
                'deactivate',
                "Product {$product->name} has transaction history (sales/purchases) and was deactivated safely instead of deleted.",
                $product
            );

            return redirect()->route('products.index')->with('warning', "Product '{$product->name}' has existing sales or purchase history. It cannot be permanently deleted and was safely deactivated instead.");
        }

        // Has zero transactions: safe to hard delete
        DB::transaction(function () use ($product) {
            $product->stockMovements()->delete();
            $product->delete();
            AuditLog::log('delete', "Permanently deleted product {$product->name}", $product);
        });

        return redirect()->route('products.index')->with('success', "Product '{$product->name}' was permanently deleted.");
    }

    public function toggleStatus(Product $product)
    {
        $product->is_active = !$product->is_active;
        $product->save();

        $statusStr = $product->is_active ? 'activated' : 'deactivated';
        AuditLog::log('status_change', "Product {$product->name} was {$statusStr}.", $product);

        return back()->with('success', "Product '{$product->name}' {$statusStr} successfully.");
    }

    public function adjustStockForm(Product $product)
    {
        return view('products.adjust_stock', compact('product'));
    }

    public function processStockAdjustment(Request $request, Product $product)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:adjustment_add,adjustment_sub,damaged,expired'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $movement = $this->stockService->adjustStock(
            $product,
            $validated['type'],
            (float) $validated['quantity'],
            $validated['reason']
        );

        return redirect()->route('inventory.index')->with(
            'success',
            "Stock adjusted for '{$product->name}'. New stock is {$movement->stock_after} {$product->unit->symbol}."
        );
    }

    public function showImport()
    {
        return view('products.import');
    }

    public function downloadTemplate(\App\Services\ProductImportService $importService)
    {
        $csv = $importService->generateTemplateCsv();
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="nuredin_market_products_template.csv"',
        ]);
    }

    public function previewImport(Request $request, \App\Services\ProductImportService $importService)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        try {
            $rawRows = $importService->parseFile($request->file('file'));
            $preview = $importService->validateAndPreview($rawRows);

            if (!$preview['success']) {
                return back()->withErrors(['file' => $preview['message']]);
            }

            session(['product_import_preview' => $preview['rows']]);
            session(['product_import_stats' => $preview['stats']]);

            return view('products.import_preview', [
                'rows' => $preview['rows'],
                'stats' => $preview['stats'],
            ]);
        } catch (\Exception $e) {
            return back()->withErrors(['file' => 'Import Error: ' . $e->getMessage()]);
        }
    }

    public function confirmImport(Request $request, \App\Services\ProductImportService $importService)
    {
        $rows = session('product_import_preview');
        if (empty($rows)) {
            return redirect()->route('products.import.show')->withErrors(['file' => 'Import session expired. Please re-upload your spreadsheet.']);
        }

        $result = $importService->commitImport($rows, auth()->id() ?? 1);

        session()->forget(['product_import_preview', 'product_import_stats']);

        return redirect()->route('products.index')->with(
            'success',
            "Successfully digitized and imported {$result['imported']} products into the catalog ({$result['skipped']} duplicates/invalid skipped)."
        );
    }
}
