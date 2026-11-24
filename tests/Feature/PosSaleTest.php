<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class PosSaleTest extends TestCase
{
    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    public function test_pos_product_search_returns_json()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->getJson('/pos/search?q=coca');

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'name' => 'Coca-Cola 300ml Glass',
        ]);
    }

    public function test_cashier_can_complete_cash_sale_and_deduct_stock()
    {
        $cashier = $this->getCashier();
        $product = Product::where('normalized_name', 'like', '%coca-cola%')->first();
        $stockBefore = (float) $product->stock_quantity;
        $clientUuid = (string) Str::uuid();

        $payload = [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'discount' => 0,
                ]
            ],
            'customer_id' => null,
            'payment_method' => 'cash',
            'discount_amount' => 0,
            'paid_amount' => 100.00,
            'client_uuid' => $clientUuid,
        ];

        $response = $this->actingAs($cashier)->postJson('/pos/sale', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $saleId = $response->json('sale_id');
        $this->assertDatabaseHas('sales', [
            'id' => $saleId,
            'payment_method' => 'cash',
            'paid_amount' => 70.00, // 2 x 35.00
            'change_amount' => 30.00, // 100 - 70
        ]);

        // Verify stock deducted
        $product->refresh();
        $this->assertEquals($stockBefore - 2, (float) $product->stock_quantity);

        // Verify stock movement logged
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity' => -2.000,
            'reference_id' => $saleId,
        ]);
    }

    public function test_double_submission_with_same_client_uuid_prevents_duplicate_sale()
    {
        $cashier = $this->getCashier();
        $product = Product::where('normalized_name', 'like', '%ambo%')->first();
        $stockBefore = (float) $product->stock_quantity;
        $clientUuid = (string) Str::uuid();

        $payload = [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'discount' => 0,
                ]
            ],
            'payment_method' => 'cash',
            'paid_amount' => 30.00,
            'client_uuid' => $clientUuid,
        ];

        // First click
        $response1 = $this->actingAs($cashier)->postJson('/pos/sale', $payload);
        $response1->assertStatus(200);
        $saleId1 = $response1->json('sale_id');

        // Second click (same UUID)
        $response2 = $this->actingAs($cashier)->postJson('/pos/sale', $payload);
        $response2->assertStatus(200);
        $saleId2 = $response2->json('sale_id');

        // Must be the identical sale record
        $this->assertEquals($saleId1, $saleId2);

        // Stock must have only been deducted once
        $product->refresh();
        $this->assertEquals($stockBefore - 1, (float) $product->stock_quantity);
    }

    public function test_selling_more_than_available_stock_is_blocked()
    {
        $cashier = $this->getCashier();
        $product = Product::where('normalized_name', 'like', '%salt%')->first();
        $excessQuantity = (float) $product->stock_quantity + 500;

        $payload = [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => $excessQuantity,
                ]
            ],
            'payment_method' => 'cash',
            'client_uuid' => (string) Str::uuid(),
        ];

        $response = $this->actingAs($cashier)->postJson('/pos/sale', $payload);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            'success' => false,
        ]);
        $this->assertStringContainsString('Insufficient stock', $response->json('message'));
    }

    public function test_credit_sale_increases_customer_debt()
    {
        $cashier = $this->getCashier();
        $customer = Customer::create([
            'name' => 'Credit Customer ' . uniqid(),
            'credit_limit' => 20000.00,
            'current_debt' => 0.00,
            'is_active' => true,
        ]);

        $product = Product::where('stock_quantity', '>', 5)->first();
        $debtBefore = (float) $customer->current_debt;

        $payload = [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ]
            ],
            'customer_id' => $customer->id,
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'client_uuid' => (string) Str::uuid(),
        ];

        $response = $this->actingAs($cashier)->postJson('/pos/sale', $payload);

        $response->assertStatus(200);
        $customer->refresh();
        $this->assertEquals($debtBefore + (float) $product->selling_price, (float) $customer->current_debt);
    }

    public function test_cashier_discount_limit_enforced()
    {
        $cashier = $this->getCashier();
        $product = Product::where('selling_price', '>=', 100)->first();

        // Attempt 20% discount (limit is 5%)
        $hugeDiscount = $product->selling_price * 0.20;

        $payload = [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ]
            ],
            'payment_method' => 'cash',
            'discount_amount' => $hugeDiscount,
            'client_uuid' => (string) Str::uuid(),
        ];

        $response = $this->actingAs($cashier)->postJson('/pos/sale', $payload);

        $response->assertStatus(422);
        $this->assertStringContainsString('exceeds permitted cashier limit', $response->json('message'));
    }
}
