<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_owner_can_record_operating_expense()
    {
        $owner = $this->getOwner();
        $category = ExpenseCategory::first();

        $response = $this->actingAs($owner)->post(route('expenses.store'), [
            'expense_category_id' => $category->id,
            'amount' => 4500.00,
            'date' => now()->toDateString(),
            'payment_method' => 'cash',
            'receipt_reference' => 'RENT-OCT-2026',
            'description' => 'Monthly shop rental payment',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expenses', [
            'expense_category_id' => $category->id,
            'amount' => 4500.00,
            'payment_method' => 'cash',
            'receipt_reference' => 'RENT-OCT-2026',
        ]);
    }

    public function test_owner_can_create_new_expense_category()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->post(route('expenses.categories.store'), [
            'name' => 'Transport & Cargo ' . uniqid(),
            'description' => 'Delivery and freight charges',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_owner_can_delete_expense()
    {
        $owner = $this->getOwner();
        $category = ExpenseCategory::first();

        $expense = Expense::create([
            'expense_category_id' => $category->id,
            'amount' => 300.00,
            'date' => now()->toDateString(),
            'description' => 'Packaging nylon bags',
            'payment_method' => 'cash',
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)->delete(route('expenses.destroy', $expense));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_cashier_cannot_access_expenses()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->get(route('expenses.index'));
        $response->assertStatus(403);

        $responsePost = $this->actingAs($cashier)->post(route('expenses.store'), []);
        $responsePost->assertStatus(403);
    }
}
