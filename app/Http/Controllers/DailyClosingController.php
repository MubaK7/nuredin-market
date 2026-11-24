<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CustomerPayment;
use App\Models\DailyClosing;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\SalePayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DailyClosingController extends Controller
{
    public function index()
    {
        $closings = DailyClosing::with('closedByUser')->latest('date')->paginate(15);
        return view('closings.index', compact('closings'));
    }

    public function create(Request $request)
    {
        $dateStr = $request->input('date', Carbon::now('Africa/Addis_Ababa')->toDateString());
        $date = Carbon::parse($dateStr, 'Africa/Addis_Ababa');

        // Check if closing already exists for this date
        $existingClosing = DailyClosing::whereDate('date', $date->toDateString())->first();

        // 1. Opening cash (from previous closing counted cash, or 0.00)
        $previousClosing = DailyClosing::whereDate('date', '<', $date->toDateString())
            ->orderByDesc('date')
            ->first();
        $openingCash = $previousClosing ? (float) $previousClosing->counted_cash : 0.00;

        // 2. Completed (non-void) sales for this date
        $salesQuery = Sale::where('status', '!=', 'voided')
            ->whereDate('created_at', $date->toDateString());

        $transactionsCount = (clone $salesQuery)->count();
        $totalSalesAmount = (float) (clone $salesQuery)->sum('grand_total');
        $creditTotal = (float) (clone $salesQuery)->where('payment_status', '!=', 'paid')->selectRaw('SUM(grand_total - paid_amount) as credit_due')->value('credit_due') ?? 0.00;

        // 3. Payment method breakdowns for completed sales
        $salesIds = (clone $salesQuery)->pluck('id');
        $cashSales = (float) SalePayment::whereIn('sale_id', $salesIds)->where('payment_method', 'cash')->sum('amount');
        $telebirrTotal = (float) SalePayment::whereIn('sale_id', $salesIds)->where('payment_method', 'telebirr')->sum('amount');
        $bankTotal = (float) SalePayment::whereIn('sale_id', $salesIds)->where('payment_method', 'bank')->sum('amount');

        // 4. Cash customer debt repayments received today
        $cashRepayments = (float) CustomerPayment::whereDate('payment_date', $date->toDateString())
            ->where('payment_method', 'cash')
            ->sum('amount');

        // 5. Cash expenses paid from drawer today
        $cashExpenses = (float) Expense::whereDate('date', $date->toDateString())
            ->where('payment_method', 'cash')
            ->sum('amount');

        $totalExpensesAmount = (float) Expense::whereDate('date', $date->toDateString())->sum('amount');

        // 6. Expected drawer cash
        $expectedCash = $openingCash + $cashSales + $cashRepayments - $cashExpenses;

        return view('closings.create', compact(
            'date',
            'existingClosing',
            'openingCash',
            'cashSales',
            'cashRepayments',
            'cashExpenses',
            'expectedCash',
            'telebirrTotal',
            'bankTotal',
            'creditTotal',
            'totalSalesAmount',
            'totalExpensesAmount',
            'transactionsCount'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'opening_cash' => 'required|numeric|min:0',
            'expected_cash' => 'required|numeric',
            'counted_cash' => 'required|numeric|min:0',
            'telebirr_total' => 'required|numeric|min:0',
            'bank_total' => 'required|numeric|min:0',
            'credit_total' => 'required|numeric|min:0',
            'total_sales_amount' => 'required|numeric|min:0',
            'total_expenses_amount' => 'required|numeric|min:0',
            'transactions_count' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $countedCash = (float) $validated['counted_cash'];
        $expectedCash = (float) $validated['expected_cash'];
        $diff = round($countedCash - $expectedCash, 2);

        $data = [
            'opening_cash' => $validated['opening_cash'],
            'expected_cash' => $expectedCash,
            'counted_cash' => $countedCash,
            'cash_difference' => $diff,
            'telebirr_total' => $validated['telebirr_total'],
            'bank_total' => $validated['bank_total'],
            'credit_total' => $validated['credit_total'],
            'total_sales_amount' => $validated['total_sales_amount'],
            'total_expenses_amount' => $validated['total_expenses_amount'],
            'transactions_count' => $validated['transactions_count'],
            'notes' => $validated['notes'] ?? null,
            'closed_by' => Auth::id(),
            'closed_at' => now(),
        ];

        $closing = DailyClosing::whereDate('date', $validated['date'])->first();
        if ($closing) {
            $closing->update($data);
        } else {
            $data['date'] = $validated['date'];
            $closing = DailyClosing::create($data);
        }

        $statusStr = $diff == 0 ? "balanced" : ($diff > 0 ? "surplus of ETB {$diff}" : "shortage of ETB {$diff}");
        AuditLog::log(
            'daily_closing',
            "Completed daily drawer closing for {$closing->date->format('Y-m-d')}. Counted: ETB {$countedCash}, Expected: ETB {$expectedCash} ({$statusStr}).",
            $closing
        );

        return redirect()->route('closings.index')->with('success', "Daily cash closing for {$closing->date->format('M d, Y')} saved successfully ({$statusStr}).");
    }
}
