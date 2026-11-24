<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Tests\TestCase;

class PurchaseManagementTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_owner_can_record_purchase_order_and_restock()
    {
        $owner = $this->getOwner();
        $supplier = Supplier::first();
        $product = Product::first();

        $stockBefore = (float) $product->stock_quantity;
        $debtBefore = (float) $supplier->current_debt;

        $response = $this->actingAs($owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 20,
                    'unit_cost' => 160.00,
                ],
            ],
            'paid_amount' => 2000.00, // Total 3200, due 1200
            'payment_method' => 'bank',
            'payment_reference' => 'CBE-PO-1234',
            'notes' => 'Bulk restocking batch',
        ]);

        $response->assertSessionHasNoErrors();
        $purchase = Purchase::latest()->first();
        $this->assertNotNull($purchase);
        $this->assertEquals(3200.00, (float) $purchase->total_amount);
        $this->assertEquals(2000.00, (float) $purchase->paid_amount);
        $this->assertEquals(1200.00, (float) $purchase->due_amount);
        $this->assertEquals('partial', $purchase->payment_status);

        // Verify product stock increased
        $product->refresh();
        $this->assertEquals($stockBefore + 20, (float) $product->stock_quantity);

        // Verify product purchase_price updated to 160.00
        $this->assertEquals(160.00, (float) $product->purchase_price);

        // Verify supplier debt increased by 1200
        $supplier->refresh();
        $this->assertEquals($debtBefore + 1200.00, (float) $supplier->current_debt);
    }

    public function test_cashier_cannot_access_purchases()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->get(route('purchases.index'));
        $response->assertStatus(403);

        $responsePost = $this->actingAs($cashier)->post(route('purchases.store'), []);
        $responsePost->assertStatus(403);
    }
}
