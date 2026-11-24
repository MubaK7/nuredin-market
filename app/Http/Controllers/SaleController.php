<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\SaleService;
use Exception;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    protected $saleService;

    public function __construct(SaleService $saleService)
    {
        $this->saleService = $saleService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Sale::with(['user', 'customer'])->latest();

        // Cashiers only see their own sales unless owner
        if ($user->isCashier()) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('search')) {
            $query->where('invoice_number', 'like', "%{$request->search}%");
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $sales = $query->paginate(20)->withQueryString();

        return view('sales.index', compact('sales'));
    }

    public function show(Sale $sale)
    {
        $user = auth()->user();
        if ($user->isCashier() && (int) $sale->user_id !== (int) $user->id) {
            abort(403, 'Unauthorized to view this sale transaction.');
        }

        $sale->load(['items.product.unit', 'payments.user', 'user', 'customer', 'voidedByUser']);

        return view('sales.show', compact('sale'));
    }

    public function receipt(Sale $sale)
    {
        $user = auth()->user();
        if ($user->isCashier() && (int) $sale->user_id !== (int) $user->id) {
            abort(403, 'Unauthorized to view this receipt.');
        }

        $sale->load(['items.product.unit', 'payments', 'user', 'customer']);

        return view('sales.receipt', compact('sale'));
    }

    public function void(Request $request, Sale $sale)
    {
        $request->validate([
            'reason' => ['required', 'string', 'min:4', 'max:500'],
        ]);

        try {
            $this->saleService->voidSale($sale, $request->reason, auth()->user());

            return redirect()->route('sales.show', $sale->id)->with(
                'success',
                "Sale #{$sale->invoice_number} has been voided successfully. Stock inventory and customer credit have been restored."
            );
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
