<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_owner_can_register_new_employee()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->post(route('employees.store'), [
            'name' => 'Amanuel Yohannes',
            'username' => 'amanuel_' . uniqid(),
            'role' => 'cashier',
            'phone' => '0911998877',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'name' => 'Amanuel Yohannes',
            'role' => 'cashier',
        ]);
    }

    public function test_owner_can_toggle_employee_active_status()
    {
        $owner = $this->getOwner();
        $testCashier = User::create([
            'name' => 'Toggle Status Cashier',
            'username' => 'toggle_' . uniqid(),
            'role' => 'cashier',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $this->assertTrue((bool) $testCashier->is_active);

        $response = $this->actingAs($owner)->post(route('employees.toggle_status', $testCashier));
        $response->assertSessionHasNoErrors();

        $testCashier->refresh();
        $this->assertFalse((bool) $testCashier->is_active);

        // Toggle back to active
        $response2 = $this->actingAs($owner)->post(route('employees.toggle_status', $testCashier));
        $testCashier->refresh();
        $this->assertTrue((bool) $testCashier->is_active);
    }

    public function test_owner_cannot_deactivate_own_account()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->post(route('employees.toggle_status', $owner));
        $response->assertSessionHas('error');

        $owner->refresh();
        $this->assertTrue((bool) $owner->is_active);
    }

    public function test_owner_can_reset_employee_password()
    {
        $owner = $this->getOwner();
        $testCashier = User::create([
            'name' => 'Reset Pwd Cashier',
            'username' => 'resetpwd_' . uniqid(),
            'role' => 'cashier',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->post(route('employees.reset_password', $testCashier), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasNoErrors();
        $testCashier->refresh();
        $this->assertTrue(Hash::check('newpassword123', $testCashier->password));
    }

    public function test_cashier_is_forbidden_from_employee_management()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->get(route('employees.index'));
        $response->assertStatus(403);

        $responsePost = $this->actingAs($cashier)->post(route('employees.store'), []);
        $responsePost->assertStatus(403);
    }
}
