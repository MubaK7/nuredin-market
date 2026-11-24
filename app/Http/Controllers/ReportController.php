<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Determine start and end datetime based on preset or custom dates.
     */
    protected function parseDateRange(Request $request): array
    {
        $preset = $request->input('preset', 'this_month');
        $now = Carbon::now('Africa/Addis_Ababa');

        switch ($preset) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'yesterday':
                $start = $now->copy()->subDay()->startOfDay();
                $end = $now->copy()->subDay()->endOfDay();
                break;
            case 'this_week':
                $start = $now->copy()->startOfWeek();
                $end = $now->copy()->endOfWeek();
                break;
            case 'last_month':
                $start = $now->copy()->subMonth()->startOfMonth();
                $end = $now->copy()->subMonth()->endOfMonth();
                break;
            case 'this_year':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                break;
            case 'custom':
                $start = $request->filled('date_from') ? Carbon::parse($request->date_from, 'Africa/Addis_Ababa')->startOfDay() : $now->copy()->startOfMonth();
                $end = $request->filled('date_to') ? Carbon::parse($request->date_to, 'Africa/Addis_Ababa')->endOfDay() : $now->copy()->endOfDay();
                break;
            case 'this_month':
            default:
                $preset = 'this_month';
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                break;
        }

        return [$start, $end, $preset];
    }

    public function index(Request $request)
    {
        [$startDate, $endDate, $preset] = $this->parseDateRange($request);

        // Filter sales (always exclude void sales)
        $salesQuery = Sale::where('status', '!=', 'voided')
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($request->filled('user_id')) {
            $salesQuery->where('user_id', $request->user_id);
        }

        $saleIds = (clone $salesQuery)->pluck('id');

        // Financial Core Metrics
        $totalRevenue = (float) (clone $salesQuery)->sum('grand_total');
        $grossSales = (float) (clone $salesQuery)->sum('subtotal');
        $discountsTotal = (float) (clone $salesQuery)->sum('discount_amount');
        $transactionsCount = (clone $salesQuery)->count();

        // Exact Cost of Goods Sold (COGS)
        $cogs = (float) (SaleItem::whereIn('sale_id', $saleIds)
            ->selectRaw('SUM(unit_cost * quantity) as total_cogs')
            ->value('total_cogs') ?? 0.00);

        $grossProfit = round($totalRevenue - $cogs, 2);
        $grossMarginPercent = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0.0;

        // Operating Expenses
        $expenseQuery = Expense::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);
        $totalExpenses = (float) $expenseQuery->sum('amount');

        // Net Operating Result (Net Profit)
        $netOperatingResult = round($grossProfit - $totalExpenses, 2);
        $netMarginPercent = $totalRevenue > 0 ? round(($netOperatingResult / $totalRevenue) * 100, 1) : 0.0;

        // Payment Methods Breakdown
        $paymentMethods = SalePayment::whereIn('sale_id', $saleIds)
            ->select('payment_method', DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->get();

        $creditSalesDue = (float) (clone $salesQuery)
            ->where('payment_status', '!=', 'paid')
            ->selectRaw('SUM(grand_total - paid_amount) as credit_due')
            ->value('credit_due') ?? 0.00;

        // Top Selling Products in Period
        $topProducts = SaleItem::whereIn('sale_id', $saleIds)
            ->select(
                'product_id',
                'product_name',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(total) as total_revenue'),
                DB::raw('SUM(unit_cost * quantity) as total_cost'),
                DB::raw('SUM(total - (unit_cost * quantity)) as total_profit')
            )
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_revenue')
            ->limit(15)
            ->get();

        // Sales by Employee / Cashier
        $salesByEmployee = (clone $salesQuery)
            ->select('user_id', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(grand_total) as total_sales'))
            ->with('user')
            ->groupBy('user_id')
            ->get();

        // Expenses by Category
        $expensesByCategory = Expense::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select('expense_category_id', DB::raw('SUM(amount) as total_amount'))
            ->with('category')
            ->groupBy('expense_category_id')
            ->get();

        // Current Inventory Valuation (Real-time snapshot)
        $inventoryCostValue = (float) Product::where('is_active', true)->sum(DB::raw('stock_quantity * purchase_price'));
        $inventoryRetailValue = (float) Product::where('is_active', true)->sum(DB::raw('stock_quantity * selling_price'));
        $lowStockCount = Product::where('is_active', true)->whereColumn('stock_quantity', '<=', 'min_stock_level')->count();

        // Debt Overview
        $totalCustomerDebt = (float) Customer::sum('current_debt');
        $totalSupplierDebt = (float) Supplier::sum('current_debt');

        // Users for filter dropdown
        $users = User::orderBy('name')->get();

        return view('reports.index', compact(
            'startDate',
            'endDate',
            'preset',
            'totalRevenue',
            'grossSales',
            'discountsTotal',
            'transactionsCount',
            'cogs',
            'grossProfit',
            'grossMarginPercent',
            'totalExpenses',
            'netOperatingResult',
            'netMarginPercent',
            'paymentMethods',
            'creditSalesDue',
            'topProducts',
            'salesByEmployee',
            'expensesByCategory',
            'inventoryCostValue',
            'inventoryRetailValue',
            'lowStockCount',
            'totalCustomerDebt',
            'totalSupplierDebt',
            'users'
        ));
    }

    /**
     * Export complete financial report and product breakdown to CSV (UTF-8 BOM).
     */
    public function export(Request $request): StreamedResponse
    {
        [$startDate, $endDate, $preset] = $this->parseDateRange($request);

        $salesQuery = Sale::where('status', '!=', 'voided')
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($request->filled('user_id')) {
            $salesQuery->where('user_id', $request->user_id);
        }

        $saleIds = (clone $salesQuery)->pluck('id');
        $totalRevenue = (float) (clone $salesQuery)->sum('grand_total');
        $cogs = (float) (SaleItem::whereIn('sale_id', $saleIds)
            ->selectRaw('SUM(unit_cost * quantity) as total_cogs')
            ->value('total_cogs') ?? 0.00);
        $grossProfit = $totalRevenue - $cogs;
        $totalExpenses = (float) Expense::whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])->sum('amount');
        $netResult = $grossProfit - $totalExpenses;

        $topProducts = SaleItem::whereIn('sale_id', $saleIds)
            ->select(
                'product_name',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(total) as total_revenue'),
                DB::raw('SUM(unit_cost * quantity) as total_cost'),
                DB::raw('SUM(total - (unit_cost * quantity)) as total_profit')
            )
            ->groupBy('product_name')
            ->orderByDesc('total_revenue')
            ->get();

        $expenses = Expense::with('category')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->latest('date')
            ->get();

        $filename = "nuredin_report_{$startDate->format('Ymd')}_to_{$endDate->format('Ymd')}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($startDate, $endDate, $totalRevenue, $cogs, $grossProfit, $totalExpenses, $netResult, $topProducts, $expenses) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM so Excel opens it with proper encoding
            fputs($handle, "\xEF\xBB\xBF");

            // Header Section
            fputcsv($handle, ['NUREDIN MINI MARKET - AUDITED FINANCIAL REPORT']);
            fputcsv($handle, ['Report Period:', $startDate->format('M d, Y') . ' to ' . $endDate->format('M d, Y')]);
            fputcsv($handle, ['Generated At:', now('Africa/Addis_Ababa')->format('Y-m-d H:i:s')]);
            fputcsv($handle, []);

            // 1. Profit & Loss Statement
            fputcsv($handle, ['=== EXECUTIVE PROFIT & LOSS (P&L) STATEMENT ===']);
            fputcsv($handle, ['Line Item', 'Amount (ETB)', 'Percentage / Notes']);
            fputcsv($handle, ['Total Net Sales Revenue', number_format($totalRevenue, 2), '100.0%']);
            fputcsv($handle, ['Less: Cost of Goods Sold (COGS)', number_format($cogs, 2), ($totalRevenue > 0 ? number_format(($cogs / $totalRevenue) * 100, 1) : 0) . '%']);
            fputcsv($handle, ['Gross Profit', number_format($grossProfit, 2), ($totalRevenue > 0 ? number_format(($grossProfit / $totalRevenue) * 100, 1) : 0) . '% Margin']);
            fputcsv($handle, ['Less: Total Operating Expenses', number_format($totalExpenses, 2), ($totalRevenue > 0 ? number_format(($totalExpenses / $totalRevenue) * 100, 1) : 0) . '%']);
            fputcsv($handle, ['Net Operating Result (Net Profit)', number_format($netResult, 2), ($totalRevenue > 0 ? number_format(($netResult / $totalRevenue) * 100, 1) : 0) . '% Net Margin']);
            fputcsv($handle, []);

            // 2. Sales by Product
            fputcsv($handle, ['=== SALES & PROFITABILITY BY PRODUCT ===']);
            fputcsv($handle, ['Product Name', 'Quantity Sold', 'Revenue (ETB)', 'Cost (ETB)', 'Gross Profit (ETB)', 'Margin %']);
            foreach ($topProducts as $p) {
                $rev = (float) $p->total_revenue;
                $cost = (float) $p->total_cost;
                $prof = (float) $p->total_profit;
                $margin = $rev > 0 ? round(($prof / $rev) * 100, 1) : 0;
                fputcsv($handle, [
                    $p->product_name,
                    $p->total_qty,
                    number_format($rev, 2),
                    number_format($cost, 2),
                    number_format($prof, 2),
                    $margin . '%',
                ]);
            }
            fputcsv($handle, []);

            // 3. Operating Expenses List
            fputcsv($handle, ['=== OPERATING EXPENSES IN PERIOD ===']);
            fputcsv($handle, ['Date', 'Category', 'Description', 'Method', 'Amount (ETB)']);
            foreach ($expenses as $e) {
                fputcsv($handle, [
                    $e->date->format('Y-m-d'),
                    $e->category->name ?? 'General',
                    $e->description,
                    ucfirst($e->payment_method),
                    number_format($e->amount, 2),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
