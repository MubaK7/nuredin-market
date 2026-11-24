<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Tests\TestCase;

class SupplierAccountsPayableTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_owner_can_register_new_supplier()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->post(route('suppliers.store'), [
            'name' => 'Merkato Sugar Traders ' . uniqid(),
            'contact_person' => 'W/ro Selam',
            'phone' => '0912334455',
            'address' => 'Merkato, Military Tera',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('suppliers', [
            'phone' => '0912334455',
        ]);
    }

    public function test_owner_can_record_supplier_debt_payment()
    {
        $owner = $this->getOwner();
        $supplier = Supplier::create([
            'name' => 'Supplier For Pay ' . uniqid(),
            'current_debt' => 5000.00,
        ]);

        $response = $this->actingAs($owner)->post(route('suppliers.payments.store', $supplier), [
            'amount' => 3000.00,
            'payment_method' => 'bank',
            'reference_number' => 'CBE-DEBT-9988',
            'payment_date' => now()->toDateString(),
            'notes' => 'Settled partial balance',
        ]);

        $response->assertSessionHasNoErrors();

        // Debt should decrease from 5000 to 2000
        $supplier->refresh();
        $this->assertEquals(2000.00, (float) $supplier->current_debt);

        // Payment record created
        $this->assertDatabaseHas('supplier_payments', [
            'supplier_id' => $supplier->id,
            'amount' => 3000.00,
            'payment_method' => 'bank',
        ]);
    }

    public function test_cashier_cannot_access_suppliers()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->get(route('suppliers.index'));
        $response->assertStatus(403);
    }
}
