<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today('Africa/Addis_Ababa');
        $startOfDay = $today->copy()->startOfDay();
        $endOfDay = $today->copy()->endOfDay();

        // 1. Today's Completed Sales
        $todaySalesQuery = Sale::where('status', 'completed')
            ->whereBetween('created_at', [$startOfDay, $endOfDay]);

        $todaySalesTotal = (float) $todaySalesQuery->sum('grand_total');
        $todayTransactionsCount = (int) $todaySalesQuery->count();

        // Today's Payments breakdown
        $todayCashSales = (float) Sale::where('status', 'completed')
            ->whereBetween('created_at', [$startOfDay, $endOfDay])
            ->where('payment_method', 'cash')
            ->sum('paid_amount');

        $todayTelebirrSales = (float) Sale::where('status', 'completed')
            ->whereBetween('created_at', [$startOfDay, $endOfDay])
            ->where('payment_method', 'telebirr')
            ->sum('paid_amount');

        $todayBankSales = (float) Sale::where('status', 'completed')
            ->whereBetween('created_at', [$startOfDay, $endOfDay])
            ->where('payment_method', 'bank_transfer')
            ->sum('paid_amount');

        $todayCreditSales = (float) Sale::where('status', 'completed')
            ->whereBetween('created_at', [$startOfDay, $endOfDay])
            ->where(function ($q) {
                $q->where('payment_method', 'credit')
                  ->orWhere('payment_status', 'unpaid')
                  ->orWhere('payment_status', 'partial');
            })
            ->sum(DB::raw('grand_total - paid_amount'));

        // 2. Today's Expenses
        $todayExpenses = (float) Expense::whereDate('date', $today)->sum('amount');

        // 3. Today's Cost of Goods Sold (COGS) & Gross Profit
        // COGS = sum(unit_cost * quantity) for items in completed sales today
        $todayCogs = (float) SaleItem::whereHas('sale', function ($q) use ($startOfDay, $endOfDay) {
            $q->where('status', 'completed')
              ->whereBetween('created_at', [$startOfDay, $endOfDay]);
        })->sum(DB::raw('unit_cost * quantity'));

        $estimatedGrossProfit = $todaySalesTotal - $todayCogs;
        $netOperatingResult = $estimatedGrossProfit - $todayExpenses;

        // 4. Inventory Overview
        $totalProducts = Product::where('is_active', true)->count();
        $lowStockProductsCount = Product::where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'min_stock')
            ->count();

        $outOfStockCount = Product::where('is_active', true)
            ->where('stock_quantity', '<=', 0)
            ->count();

        // 5. Debt Totals
        $customerOutstandingDebts = (float) Customer::where('is_active', true)->sum('current_debt');
        $supplierOutstandingDebts = (float) Supplier::sum('current_debt');

        // 6. Recent Sales (latest 8)
        $recentSales = Sale::with(['user', 'customer'])
            ->latest()
            ->take(8)
            ->get();

        // 7. Recent Purchases (latest 5)
        $recentPurchases = Purchase::with(['supplier', 'user'])
            ->latest()
            ->take(5)
            ->get();

        // 8. Low-stock products list (top 6 urgent)
        $lowStockProducts = Product::with(['category', 'unit'])
            ->where('is_active', true)
            ->whereColumn('stock_quantity', '<=', 'min_stock')
            ->orderBy('stock_quantity', 'asc')
            ->take(6)
            ->get();

        // 9. Last 7 Days Sales Trend for Chart.js
        $chartDates = [];
        $chartSalesData = [];
        $chartProfitData = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today('Africa/Addis_Ababa')->subDays($i);
            $dayStart = $day->copy()->startOfDay();
            $dayEnd = $day->copy()->endOfDay();

            $dateLabel = $day->format('D, M d');
            $chartDates[] = $dateLabel;

            $daySaleTotal = (float) Sale::where('status', 'completed')
                ->whereBetween('created_at', [$dayStart, $dayEnd])
                ->sum('grand_total');
            $chartSalesData[] = $daySaleTotal;

            $dayCogsTotal = (float) SaleItem::whereHas('sale', function ($q) use ($dayStart, $dayEnd) {
                $q->where('status', 'completed')
                  ->whereBetween('created_at', [$dayStart, $dayEnd]);
            })->sum(DB::raw('unit_cost * quantity'));

            $dayExpensesTotal = (float) Expense::whereDate('date', $day)->sum('amount');

            $chartProfitData[] = max(0, $daySaleTotal - $dayCogsTotal - $dayExpensesTotal);
        }

        return view('dashboard.index', compact(
            'todaySalesTotal',
            'todayTransactionsCount',
            'todayExpenses',
            'estimatedGrossProfit',
            'netOperatingResult',
            'todayCashSales',
            'todayTelebirrSales',
            'todayBankSales',
            'todayCreditSales',
            'totalProducts',
            'lowStockProductsCount',
            'outOfStockCount',
            'customerOutstandingDebts',
            'supplierOutstandingDebts',
            'recentSales',
            'recentPurchases',
            'lowStockProducts',
            'chartDates',
            'chartSalesData',
            'chartProfitData'
        ));
    }
}
