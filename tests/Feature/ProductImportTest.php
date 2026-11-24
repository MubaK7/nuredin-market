<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    public function test_can_download_csv_template()
    {
        $owner = $this->getOwner();
        $response = $this->actingAs($owner)->get('/products/import/template');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Product Name', $response->getContent());
        $this->assertStringContainsString('Purchase Price', $response->getContent());
        $this->assertStringContainsString('Selling Price', $response->getContent());
    }

    public function test_excel_import_preview_validates_and_detects_duplicates()
    {
        $owner = $this->getOwner();
        $uniqueName = 'Addis Pure Honey ' . uniqid();

        // Create a test CSV with 3 rows:
        // 1. Brand new valid product
        // 2. Existing product in DB (Duplicate)
        // 3. Invalid row (missing price)
        $csvContent = "\xEF\xBB\xBF" .
            "Product Name,Category,Unit,Purchase Price,Selling Price,Initial Stock,Minimum Stock,Description\n" .
            "{$uniqueName},Food & Groceries,bottle,280.00,340.00,15,5,Organic highland honey\n" .
            "Chef Cooking Oil 5 Liter,Food & Groceries,bottle,1100.00,1250.00,10,5,Duplicate product\n" .
            "Broken Row Without Price,Food & Groceries,packet,invalid_price,35.00,10,5,Bad row\n";

        $file = UploadedFile::fake()->createWithContent('products_test.csv', $csvContent);

        $response = $this->actingAs($owner)->post('/products/import/preview', [
            'file' => $file,
        ]);

        $response->assertStatus(200);
        $response->assertSeeText('Spreadsheet Import Preview & Validation', false);
        $response->assertSeeText($uniqueName, false);
        $response->assertSeeText('Duplicate', false);
        $response->assertSeeText('Invalid', false);

        // Verify session was populated with preview data
        $this->assertTrue(session()->has('product_import_preview'));
        $stats = session('product_import_stats');
        $this->assertEquals(3, $stats['total']);
        $this->assertEquals(1, $stats['valid']);
        $this->assertEquals(1, $stats['duplicates']);
        $this->assertEquals(1, $stats['errors']);
    }

    public function test_confirm_import_saves_valid_products_and_initial_stock()
    {
        $owner = $this->getOwner();
        $uniqueName = 'Kolo Roasted Barley ' . uniqid();
        $normalizedName = Product::normalizeName($uniqueName);

        // Staged preview session with 1 valid item
        $stagedRows = [
            [
                'row_number' => 2,
                'name' => $uniqueName,
                'normalized_name' => $normalizedName,
                'category' => 'Snacks & Sweets',
                'unit' => 'packet',
                'purchase_price' => 30.00,
                'selling_price' => 45.00,
                'initial_stock' => 50.000,
                'min_stock' => 10.000,
                'description' => 'Crispy roasted barley snack',
                'status' => 'valid',
                'errors' => [],
            ],
            [
                'row_number' => 3,
                'name' => 'Chef Cooking Oil 5 Liter',
                'normalized_name' => 'chef cooking oil 5 liter',
                'category' => 'Food & Groceries',
                'unit' => 'bottle',
                'purchase_price' => 1100.00,
                'selling_price' => 1250.00,
                'initial_stock' => 10,
                'min_stock' => 5,
                'description' => 'Duplicate item',
                'status' => 'duplicate',
                'errors' => ['Already exists'],
            ],
        ];

        session(['product_import_preview' => $stagedRows]);

        $response = $this->actingAs($owner)->post('/products/import/confirm');

        $response->assertRedirect('/products');
        $response->assertSessionHas('success');

        // Verify item was created
        $this->assertDatabaseHas('products', [
            'name' => $uniqueName,
            'normalized_name' => $normalizedName,
            'stock_quantity' => 50.000,
        ]);

        $product = Product::where('normalized_name', $normalizedName)->first();

        // Verify stock movement was created
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'initial_stock',
            'quantity' => 50.000,
        ]);
    }
}
