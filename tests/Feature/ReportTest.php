<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ReportTest extends TestCase
{
    protected function getOwner()
    {
        return User::where('username', 'owner')->first();
    }

    protected function getCashier()
    {
        return User::where('username', 'cashier')->first();
    }

    public function test_owner_can_view_financial_reports_with_live_db_metrics()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->get(route('reports.index', ['preset' => 'this_month']));
        $response->assertStatus(200);

        // Verify key business accounting components are present
        $response->assertSeeText('Financial Reports & Profitability', false);
        $response->assertSeeText('Net Sales Revenue', false);
        $response->assertSeeText('Cost of Goods Sold (COGS)', false);
        $response->assertSeeText('Gross Profit', false);
        $response->assertSeeText('Net Operating Result', false);
        $response->assertSeeText('Executive Profit & Loss Statement (P&L)', false);
        $response->assertSeeText('Current Working Capital & Balance Sheet Snapshot', false);
    }

    public function test_owner_can_export_financial_report_to_csv()
    {
        $owner = $this->getOwner();

        $response = $this->actingAs($owner)->get(route('reports.export', ['preset' => 'this_month']));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('NUREDIN MINI MARKET - AUDITED FINANCIAL REPORT', $content);
        $this->assertStringContainsString('=== EXECUTIVE PROFIT & LOSS (P&L) STATEMENT ===', $content);
        $this->assertStringContainsString('Total Net Sales Revenue', $content);
        $this->assertStringContainsString('Gross Profit', $content);
    }

    public function test_cashier_is_forbidden_from_financial_reports()
    {
        $cashier = $this->getCashier();

        $response = $this->actingAs($cashier)->get(route('reports.index'));
        $response->assertStatus(403);

        $responseExport = $this->actingAs($cashier)->get(route('reports.export'));
        $responseExport->assertStatus(403);
    }
}
