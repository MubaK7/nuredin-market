<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::withCount('purchases')->latest();

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'LIKE', $term)
                  ->orWhere('contact_person', 'LIKE', $term)
                  ->orWhere('phone', 'LIKE', $term);
            });
        }

        if ($request->filled('has_debt')) {
            if ($request->has_debt === 'yes') {
                $query->where('current_debt', '>', 0);
            } elseif ($request->has_debt === 'no') {
                $query->where('current_debt', '<=', 0);
            }
        }

        $suppliers = $query->paginate(20)->withQueryString();
        $totalPayable = Supplier::sum('current_debt');

        return view('suppliers.index', compact('suppliers', 'totalPayable'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $supplier = Supplier::create([
            'name' => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'current_debt' => 0.00,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLog::log('supplier_create', "Registered new supplier: {$supplier->name}", $supplier);

        return redirect()->route('suppliers.index')->with('success', "Supplier '{$supplier->name}' registered successfully.");
    }

    public function show(Supplier $supplier)
    {
        $supplier->load([
            'purchases' => function ($q) {
                $q->latest()->limit(50);
            },
            'payments' => function ($q) {
                $q->latest()->limit(50);
            },
            'payments.paidByUser',
        ]);

        return view('suppliers.show', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $oldValues = $supplier->toArray();
        $supplier->update($validated);

        AuditLog::log('supplier_update', "Updated supplier: {$supplier->name}", $supplier, $oldValues, $supplier->toArray());

        return back()->with('success', "Supplier information updated.");
    }

    public function storePayment(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,telebirr,bank',
            'reference_number' => 'nullable|string|max:100',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $amount = (float) $validated['amount'];

        DB::transaction(function () use ($supplier, $validated, $amount) {
            $lockedSupplier = Supplier::lockForUpdate()->findOrFail($supplier->id);

            // Record payment
            SupplierPayment::create([
                'supplier_id' => $lockedSupplier->id,
                'purchase_id' => null, // General debt repayment
                'amount' => $amount,
                'payment_method' => $validated['payment_method'],
                'reference_number' => $validated['reference_number'] ?? ('SPAY-' . date('YmdHis')),
                'payment_date' => $validated['payment_date'],
                'paid_by' => Auth::id(),
                'notes' => $validated['notes'] ?? 'Accounts payable debt repayment',
            ]);

            // Deduct debt (cannot go below 0 unless credit advance)
            $oldDebt = (float) $lockedSupplier->current_debt;
            $newDebt = max(0.00, $oldDebt - $amount);
            $lockedSupplier->current_debt = $newDebt;
            $lockedSupplier->save();

            AuditLog::log(
                'supplier_payment',
                "Paid ETB {$amount} to supplier {$lockedSupplier->name}. Debt reduced from ETB {$oldDebt} to ETB {$newDebt}.",
                $lockedSupplier,
                ['current_debt' => $oldDebt],
                ['current_debt' => $newDebt]
            );
        });

        return back()->with('success', "Payment of ETB " . number_format($amount, 2) . " recorded. Supplier debt balance updated.");
    }
}
