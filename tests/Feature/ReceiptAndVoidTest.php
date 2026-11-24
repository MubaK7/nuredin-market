<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReceiptAndVoidTest extends TestCase
{
    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    public function test_thermal_receipt_renders_properly()
    {
        $owner = $this->getOwner();
        $sale = Sale::first();

        $response = $this->actingAs($owner)->get("/sales/{$sale->id}/receipt");

        $response->assertStatus(200);
        $response->assertSee('NUREDIN MINI MARKET');
        $response->assertSee('SALES RECEIPT');
        $response->assertSee($sale->invoice_number);
    }

    public function test_cashier_can_print_own_sale_receipt()
    {
        $cashier = $this->getCashier();
        $sale = Sale::where('user_id', $cashier->id)->first();
        $this->assertNotNull($sale);

        $response = $this->actingAs($cashier)->get("/sales/{$sale->id}/receipt");
        $response->assertStatus(200);
        $response->assertSee($sale->invoice_number);
    }

    public function test_owner_can_void_sale_and_reverse_inventory()
    {
        $owner = $this->getOwner();
        $saleService = app(SaleService::class);
        $product = Product::first();
        $stockBefore = (float) $product->stock_quantity;

        // Create a completed sale
        $sale = $saleService->processSale([
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'discount' => 0]
            ],
            'payment_method' => 'cash',
            'client_uuid' => (string) Str::uuid(),
        ], $owner);

        $product->refresh();
        $this->assertEquals($stockBefore - 2, (float) $product->stock_quantity);

        // Owner voids the sale
        $response = $this->actingAs($owner)->post("/sales/{$sale->id}/void", [
            'reason' => 'Customer changed mind immediately after paying',
        ]);

        $response->assertRedirect("/sales/{$sale->id}");
        $sale->refresh();
        $this->assertEquals('voided', $sale->status);
        $this->assertEquals('Customer changed mind immediately after paying', $sale->void_reason);

        // Stock must be restored
        $product->refresh();
        $this->assertEquals($stockBefore, (float) $product->stock_quantity);

        // Movement with void_sale logged
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'void_sale',
            'quantity' => 2.000,
        ]);
    }

    public function test_voiding_credit_sale_reverses_customer_debt()
    {
        $owner = $this->getOwner();
        $saleService = app(SaleService::class);
        $customer = Customer::where('name', 'like', '%Almaz%')->first();
        $debtBefore = (float) $customer->current_debt;
        $product = Product::first();

        // Create a credit sale
        $sale = $saleService->processSale([
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'discount' => 0]
            ],
            'customer_id' => $customer->id,
            'payment_method' => 'credit',
            'client_uuid' => (string) Str::uuid(),
        ], $owner);

        $customer->refresh();
        $this->assertEquals($debtBefore + (float) $product->selling_price, (float) $customer->current_debt);

        // Void the credit sale
        $this->actingAs($owner)->post("/sales/{$sale->id}/void", [
            'reason' => 'Return and cancellation of credit purchase',
        ]);

        $customer->refresh();
        $this->assertEquals($debtBefore, (float) $customer->current_debt);
    }

    public function test_cashier_is_forbidden_from_voiding_sales()
    {
        $cashier = $this->getCashier();
        $sale = Sale::where('status', 'completed')->first();

        $response = $this->actingAs($cashier)->post("/sales/{$sale->id}/void", [
            'reason' => 'Unauthorized cashier void attempt',
        ]);

        $response->assertStatus(403);
    }
}
