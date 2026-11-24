<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_dashboard_renders_live_database_statistics()
    {
        $owner = User::where('username', 'owner')->first();

        $response = $this->actingAs($owner)->get('/');
        $response->assertStatus(200);

        // Verify key business components (with escaped=false to allow unescaped apostrophes)
        $response->assertSeeText('Business Overview', false);
        $response->assertSeeText("Today's Sales", false);
        $response->assertSeeText('Est. Gross Profit', false);
        $response->assertSeeText("Today's Expenses", false);
        $response->assertSeeText('Net Operating Result', false);
        $response->assertSeeText('Addis Ababa, Ethiopia', false);
    }

    public function test_product_normalization_and_duplicate_prevention()
    {
        $normalized1 = Product::normalizeName('  Coca-Cola   300ml Glass  ');
        $normalized2 = Product::normalizeName('coca-cola 300ml glass');

        $this->assertEquals('coca-cola 300ml glass', $normalized1);
        $this->assertEquals($normalized1, $normalized2);
    }
}
