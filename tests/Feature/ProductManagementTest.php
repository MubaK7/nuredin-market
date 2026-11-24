<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    public function test_owner_can_create_product_with_initial_stock()
    {
        $owner = $this->getOwner();
        $category = Category::first();
        $unit = Unit::first();
        $testName = 'Al-Arousa Black Tea ' . uniqid();
        $normalizedName = Product::normalizeName($testName);

        $response = $this->actingAs($owner)->post('/products', [
            'name' => $testName,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'purchase_price' => 140.00,
            'selling_price' => 175.00,
            'stock_quantity' => 25.000,
            'min_stock' => 5.000,
            'description' => 'Fine black tea leaves packet',
        ]);

        $response->assertRedirect('/products');
        $this->assertDatabaseHas('products', [
            'name' => $testName,
            'normalized_name' => $normalizedName,
            'selling_price' => 175.00,
        ]);

        // Verify initial stock movement logged
        $product = Product::where('normalized_name', $normalizedName)->first();
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'initial_stock',
            'quantity' => 25.000,
        ]);
    }

    public function test_duplicate_product_name_is_prevented()
    {
        $owner = $this->getOwner();
        $category = Category::first();
        $unit = Unit::first();

        // Attempt to create product with existing normalized name with extra whitespace
        $response = $this->actingAs($owner)->post('/products', [
            'name' => '  coca-cola   300ml   glass  ',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'purchase_price' => 25.00,
            'selling_price' => 35.00,
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_price_change_is_audited()
    {
        $owner = $this->getOwner();
        $product = Product::first();

        $oldSelling = (float) $product->selling_price;
        $newSelling = $oldSelling + 25.00;

        $response = $this->actingAs($owner)->put("/products/{$product->id}", [
            'name' => $product->name,
            'category_id' => $product->category_id,
            'unit_id' => $product->unit_id,
            'purchase_price' => $product->purchase_price,
            'selling_price' => $newSelling,
            'min_stock' => $product->min_stock,
            'is_active' => 1,
        ]);

        $response->assertRedirect('/products');
        $product->refresh();
        $this->assertEquals($newSelling, (float) $product->selling_price);

        // Check audit log for price change
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'price_change',
            'entity_id' => $product->id,
        ]);
    }

    public function test_product_with_sales_history_cannot_be_hard_deleted()
    {
        $owner = $this->getOwner();
        $productWithSale = Product::whereHas('saleItems')->first();
        $this->assertNotNull($productWithSale);

        $response = $this->actingAs($owner)->delete("/products/{$productWithSale->id}");

        $response->assertRedirect('/products');
        // Row still exists in database, but marked inactive
        $this->assertDatabaseHas('products', [
            'id' => $productWithSale->id,
            'is_active' => false,
        ]);
    }

    public function test_product_without_history_is_permanently_deleted()
    {
        $owner = $this->getOwner();
        $category = Category::first();
        $unit = Unit::first();
        $uniqueName = 'Temporary Promo Product ' . uniqid();

        $brandNewProduct = Product::create([
            'name' => $uniqueName,
            'normalized_name' => Product::normalizeName($uniqueName),
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'purchase_price' => 10,
            'selling_price' => 15,
            'stock_quantity' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->delete("/products/{$brandNewProduct->id}");

        $response->assertRedirect('/products');
        $this->assertDatabaseMissing('products', [
            'id' => $brandNewProduct->id,
        ]);
    }

    public function test_toggle_product_status()
    {
        $owner = $this->getOwner();
        $product = Product::first();
        $initialStatus = $product->is_active;

        $response = $this->actingAs($owner)->post("/products/{$product->id}/toggle-status");
        $response->assertSessionHas('success');

        $product->refresh();
        $this->assertEquals(!$initialStatus, $product->is_active);
    }
}
