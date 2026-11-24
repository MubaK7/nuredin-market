<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Tests\TestCase;

class RouteHealthTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_all_owner_routes_render_200_ok()
    {
        $owner = $this->getOwner();
        $product = Product::first();
        $supplier = Supplier::first();
        $customer = Customer::first();
        $sale = Sale::first();
        $purchase = Purchase::first();

        $routes = [
            '/',
            '/dashboard',
            '/pos',
            '/sales',
            '/closings',
            '/closings/create',
            '/products',
            '/products/create',
            '/products/' . $product->id . '/edit',
            '/products/' . $product->id . '/adjust-stock',
            '/products/import',
            '/products/import/template',
            '/categories',
            '/inventory',
            '/purchases',
            '/purchases/create',
            '/purchases/' . $purchase->id,
            '/suppliers',
            '/suppliers/' . $supplier->id,
            '/customers',
            '/customers/' . $customer->id,
            '/expenses',
            '/expenses/create',
            '/reports',
            '/reports/export',
            '/employees',
            '/audit-logs',
            '/settings',
            '/settings/backup',
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($owner)->get($uri);
            $this->assertTrue(
                in_array($response->getStatusCode(), [200, 302]),
                "Route [{$uri}] failed with HTTP " . $response->getStatusCode()
            );
        }
    }

    public function test_cashier_can_access_only_permitted_endpoints()
    {
        $cashier = $this->getCashier();

        // Allowed for Cashier
        $this->actingAs($cashier)->get('/pos')->assertStatus(200);
        $this->actingAs($cashier)->get('/sales')->assertStatus(200);
        $this->actingAs($cashier)->get('/closings')->assertStatus(200);
        $this->actingAs($cashier)->get('/closings/create')->assertStatus(200);

        // Forbidden for Cashier (Strict 403 Backend Guard)
        $forbiddenUris = [
            '/',
            '/dashboard',
            '/products',
            '/products/create',
            '/products/import',
            '/categories',
            '/inventory',
            '/purchases',
            '/purchases/create',
            '/suppliers',
            '/customers',
            '/expenses',
            '/expenses/create',
            '/reports',
            '/reports/export',
            '/employees',
            '/audit-logs',
            '/settings',
            '/settings/backup',
        ];

        foreach ($forbiddenUris as $uri) {
            $response = $this->actingAs($cashier)->get($uri);
            $this->assertEquals(
                403,
                $response->getStatusCode(),
                "Cashier should be forbidden from [{$uri}] but got HTTP " . $response->getStatusCode()
            );
        }
    }
}
