<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::with(['category', 'user'])->latest('date')->latest('id');

        if ($request->filled('category_id')) {
            $query->where('expense_category_id', $request->category_id);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        // Summary metrics based on filtered criteria
        $summaryQuery = clone $query;
        $totalExpenses = $summaryQuery->sum('amount');
        $cashExpenses = (clone $query)->where('payment_method', 'cash')->sum('amount');
        $telebirrExpenses = (clone $query)->where('payment_method', 'telebirr')->sum('amount');
        $bankExpenses = (clone $query)->where('payment_method', 'bank')->sum('amount');

        $expenses = $query->paginate(20)->withQueryString();
        $categories = ExpenseCategory::orderBy('name')->get();

        return view('expenses.index', compact(
            'expenses',
            'categories',
            'totalExpenses',
            'cashExpenses',
            'telebirrExpenses',
            'bankExpenses'
        ));
    }

    public function create()
    {
        $categories = ExpenseCategory::orderBy('name')->get();
        return view('expenses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'payment_method' => 'required|in:cash,telebirr,bank',
            'description' => 'nullable|string|max:500',
            'receipt_reference' => 'nullable|string|max:100',
        ]);

        $expense = Expense::create([
            'expense_category_id' => $validated['expense_category_id'],
            'amount' => $validated['amount'],
            'date' => $validated['date'],
            'payment_method' => $validated['payment_method'],
            'description' => !empty($validated['description']) ? $validated['description'] : 'Operating expense',
            'receipt_reference' => $validated['receipt_reference'] ?? null,
            'user_id' => Auth::id(),
        ]);

        $categoryName = $expense->category->name ?? 'General';
        AuditLog::log(
            'expense_create',
            "Recorded expense of ETB {$expense->amount} for '{$categoryName}' ({$expense->payment_method})",
            $expense
        );

        return redirect()->route('expenses.index')->with('success', "Expense of ETB " . number_format($expense->amount, 2) . " recorded successfully.");
    }

    public function destroy(Expense $expense)
    {
        $oldValues = $expense->toArray();
        $expense->delete();

        AuditLog::log('expense_delete', "Deleted expense record of ETB {$oldValues['amount']}", null, $oldValues);

        return back()->with('success', "Expense record removed.");
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:expense_categories,name',
            'description' => 'nullable|string|max:500',
        ]);

        $cat = ExpenseCategory::create($validated);
        AuditLog::log('expense_category_create', "Added new expense category: {$cat->name}", $cat);

        return back()->with('success', "Expense category '{$cat->name}' added.");
    }
}
