<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_owner_can_record_manual_stock_addition()
    {
        $owner = $this->getOwner();
        $product = Product::first();
        $initialStock = (float) $product->stock_quantity;

        $response = $this->actingAs($owner)->post("/products/{$product->id}/adjust-stock", [
            'type' => 'adjustment_add',
            'quantity' => 10,
            'reason' => 'Found 10 uncounted boxes on top shelf during morning audit',
        ]);

        $response->assertRedirect('/inventory');
        $product->refresh();
        $this->assertEquals($initialStock + 10, (float) $product->stock_quantity);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'adjustment_add',
            'quantity' => 10.000,
            'stock_before' => $initialStock,
            'stock_after' => $initialStock + 10,
        ]);
    }

    public function test_owner_can_record_damaged_goods_deduction()
    {
        $owner = $this->getOwner();
        $product = Product::first();
        $initialStock = (float) $product->stock_quantity;

        $response = $this->actingAs($owner)->post("/products/{$product->id}/adjust-stock", [
            'type' => 'damaged',
            'quantity' => 2,
            'reason' => 'Glass bottle cracked during customer handling on floor',
        ]);

        $response->assertRedirect('/inventory');
        $product->refresh();
        $this->assertEquals($initialStock - 2, (float) $product->stock_quantity);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'damaged',
            'quantity' => -2.000,
            'stock_before' => $initialStock,
            'stock_after' => $initialStock - 2,
        ]);
    }

    public function test_cashier_is_forbidden_from_adjusting_stock()
    {
        $cashier = $this->getCashier();
        $product = Product::first();

        $response = $this->actingAs($cashier)->post("/products/{$product->id}/adjust-stock", [
            'type' => 'adjustment_add',
            'quantity' => 5,
            'reason' => 'Unauthorized adjustment attempt',
        ]);

        $response->assertStatus(403);
    }
}
