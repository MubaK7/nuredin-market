<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\User;
use Tests\TestCase;

class CustomerCreditRepaymentTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_owner_can_register_new_customer()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->post(route('customers.store'), [
            'name' => 'W/ro Roman ' . uniqid(),
            'phone' => '0911889900',
            'credit_limit' => 3000.00,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', [
            'phone' => '0911889900',
        ]);
    }

    public function test_record_customer_debt_repayment_and_generate_voucher()
    {
        $owner = $this->getOwner();
        $customer = Customer::create([
            'name' => 'Repay Test Customer ' . uniqid(),
            'phone' => '0911556677',
            'credit_limit' => 5000.00,
            'current_debt' => 2500.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->post(route('customers.payments.store', $customer), [
            'amount' => 1500.00,
            'payment_method' => 'telebirr',
            'reference_number' => 'TLB-REPAY-123',
            'payment_date' => now()->toDateString(),
            'notes' => 'Partial debt repayment via Telebirr',
        ]);

        $payment = CustomerPayment::latest()->first();
        $this->assertNotNull($payment);

        $response->assertRedirect(route('customers.payments.receipt', $payment));

        // Customer debt reduced from 2500 to 1000
        $customer->refresh();
        $this->assertEquals(1000.00, (float) $customer->current_debt);

        // Voucher receipt view renders correctly
        $receiptResponse = $this->actingAs($owner)->get(route('customers.payments.receipt', $payment));
        $receiptResponse->assertStatus(200);
        $receiptResponse->assertSeeText('Debt Repayment Voucher', false);
        $receiptResponse->assertSeeText($customer->name, false);
        $receiptResponse->assertSeeText('1,500.00', false);
    }

    public function test_cashier_cannot_access_customers_management()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->get(route('customers.index'));
        $response->assertStatus(403);
    }
}
