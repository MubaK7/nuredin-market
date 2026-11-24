<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::withCount('sales')->latest();

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'LIKE', $term)
                  ->orWhere('phone', 'LIKE', $term)
                  ->orWhere('address', 'LIKE', $term);
            });
        }

        if ($request->filled('has_debt')) {
            if ($request->has_debt === 'yes') {
                $query->where('current_debt', '>', 0);
            } elseif ($request->has_debt === 'no') {
                $query->where('current_debt', '<=', 0);
            }
        }

        $customers = $query->paginate(20)->withQueryString();
        $totalReceivable = Customer::sum('current_debt');

        return view('customers.index', compact('customers', 'totalReceivable'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'credit_limit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $customer = Customer::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'credit_limit' => $validated['credit_limit'] ?? 0.00,
            'current_debt' => 0.00,
            'is_active' => true,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLog::log('customer_create', "Registered new customer: {$customer->name}", $customer);

        return redirect()->route('customers.index')->with('success', "Customer '{$customer->name}' registered successfully.");
    }

    public function show(Customer $customer)
    {
        $customer->load([
            'sales' => function ($q) {
                $q->where('status', '!=', 'void')->latest()->limit(50);
            },
            'payments' => function ($q) {
                $q->latest()->limit(50);
            },
            'payments.receivedByUser',
        ]);

        return view('customers.show', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'credit_limit' => 'nullable|numeric|min:0',
            'is_active' => 'required|boolean',
            'notes' => 'nullable|string|max:1000',
        ]);

        $oldValues = $customer->toArray();
        $customer->update($validated);

        AuditLog::log('customer_update', "Updated customer: {$customer->name}", $customer, $oldValues, $customer->toArray());

        return back()->with('success', "Customer information updated.");
    }

    public function storePayment(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,telebirr,bank',
            'reference_number' => 'nullable|string|max:100',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $amount = (float) $validated['amount'];

        $payment = DB::transaction(function () use ($customer, $validated, $amount) {
            $lockedCustomer = Customer::lockForUpdate()->findOrFail($customer->id);

            $ref = $validated['reference_number'] ?: ('CRV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)));

            $paymentRecord = CustomerPayment::create([
                'customer_id' => $lockedCustomer->id,
                'sale_id' => null, // General debt repayment
                'amount' => $amount,
                'payment_method' => $validated['payment_method'],
                'reference_number' => $ref,
                'payment_date' => $validated['payment_date'],
                'received_by' => Auth::id(),
                'notes' => $validated['notes'] ?? 'Customer debt repayment',
            ]);

            $oldDebt = (float) $lockedCustomer->current_debt;
            $newDebt = max(0.00, $oldDebt - $amount);
            $lockedCustomer->current_debt = $newDebt;
            $lockedCustomer->save();

            AuditLog::log(
                'customer_debt_repayment',
                "Received ETB {$amount} debt repayment from customer {$lockedCustomer->name}. Balance reduced from ETB {$oldDebt} to ETB {$newDebt}.",
                $lockedCustomer,
                ['current_debt' => $oldDebt],
                ['current_debt' => $newDebt]
            );

            return $paymentRecord;
        });

        return redirect()->route('customers.payments.receipt', $payment)
            ->with('success', "Repayment of ETB " . number_format($amount, 2) . " received. Voucher receipt generated.");
    }

    public function paymentReceipt(CustomerPayment $payment)
    {
        $payment->load(['customer', 'receivedByUser']);
        return view('customers.receipt', compact('payment'));
    }
}
