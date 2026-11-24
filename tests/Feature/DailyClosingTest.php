<?php

namespace Tests\Feature;

use App\Models\DailyClosing;
use App\Models\User;
use Tests\TestCase;

class DailyClosingTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_closing_create_page_renders_expected_figures()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->get(route('closings.create'));
        $response->assertStatus(200);
        $response->assertSeeText('Daily Cash Closing', false);
        $response->assertSeeText('System Cash Drawer Reconciliation', false);
        $response->assertSeeText('Physical Cash Count & Settlement', false);
    }

    public function test_user_can_submit_daily_cash_closing_with_difference()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->post(route('closings.store'), [
            'date' => now()->toDateString(),
            'opening_cash' => 500.00,
            'expected_cash' => 2500.00,
            'counted_cash' => 2550.00, // 50 ETB surplus
            'telebirr_total' => 1200.00,
            'bank_total' => 450.00,
            'credit_total' => 300.00,
            'total_sales_amount' => 3950.00,
            'total_expenses_amount' => 150.00,
            'transactions_count' => 18,
            'notes' => '50 ETB surplus from customer tip in counter drawer',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('closings.index'));

        $closing = DailyClosing::whereDate('date', now()->toDateString())->first();
        $this->assertNotNull($closing);
        $this->assertEquals(2550.00, (float) $closing->counted_cash);
        $this->assertEquals(2500.00, (float) $closing->expected_cash);
        $this->assertEquals(50.00, (float) $closing->cash_difference);

        // Check that index page shows the closing record
        $indexResponse = $this->actingAs($cashier)->get(route('closings.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSeeText('2,550.00', false);
        $indexResponse->assertSeeText('Over', false);
    }
}
