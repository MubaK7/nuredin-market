<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    public function test_cashier_cannot_access_owner_only_routes()
    {
        $cashier = User::where('username', 'cashier')->first();

        // 1. Dashboard
        $response = $this->actingAs($cashier)->get('/');
        $response->assertStatus(403);

        // 2. Financial Reports & Profit
        $response = $this->actingAs($cashier)->get('/reports');
        $response->assertStatus(403);

        // 3. System Settings
        $response = $this->actingAs($cashier)->get('/settings');
        $response->assertStatus(403);

        // 4. Employees Management
        $response = $this->actingAs($cashier)->get('/employees');
        $response->assertStatus(403);

        // 5. Audit Logs
        $response = $this->actingAs($cashier)->get('/audit-logs');
        $response->assertStatus(403);

        // 6. Expenses Management
        $response = $this->actingAs($cashier)->get('/expenses');
        $response->assertStatus(403);

        // 7. Products Catalog Management
        $response = $this->actingAs($cashier)->get('/products');
        $response->assertStatus(403);
    }

    public function test_cashier_can_access_pos_and_own_sales()
    {
        $cashier = User::where('username', 'cashier')->first();

        $response = $this->actingAs($cashier)->get('/pos');
        $response->assertStatus(200);

        $response = $this->actingAs($cashier)->get('/sales');
        $response->assertStatus(200);
    }

    public function test_owner_can_access_all_management_modules()
    {
        $owner = User::where('username', 'owner')->first();

        $this->actingAs($owner)->get('/')->assertStatus(200);
        $this->actingAs($owner)->get('/pos')->assertStatus(200);
        $this->actingAs($owner)->get('/products')->assertStatus(200);
        $this->actingAs($owner)->get('/categories')->assertStatus(200);
        $this->actingAs($owner)->get('/inventory')->assertStatus(200);
        $this->actingAs($owner)->get('/purchases')->assertStatus(200);
        $this->actingAs($owner)->get('/suppliers')->assertStatus(200);
        $this->actingAs($owner)->get('/customers')->assertStatus(200);
        $this->actingAs($owner)->get('/expenses')->assertStatus(200);
        $this->actingAs($owner)->get('/closings')->assertStatus(200);
        $this->actingAs($owner)->get('/reports')->assertStatus(200);
        $this->actingAs($owner)->get('/employees')->assertStatus(200);
        $this->actingAs($owner)->get('/audit-logs')->assertStatus(200);
        $this->actingAs($owner)->get('/settings')->assertStatus(200);
    }
}
