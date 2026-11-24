<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SystemSetting;
use App\Services\SaleService;
use Exception;
use Illuminate\Http\Request;

class PosController extends Controller
{
    protected $saleService;

    public function __construct(SaleService $saleService)
    {
        $this->saleService = $saleService;
    }

    public function index()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $recentProducts = Product::with(['category', 'unit'])
            ->where('is_active', true)
            ->orderBy('name')
            ->take(30)
            ->get();

        $allowNegativeStock = SystemSetting::get('allow_negative_stock', false);
        $maxCashierDiscount = (float) SystemSetting::get('max_cashier_discount', 5.0);
        $receiptWidth = SystemSetting::get('receipt_width', '80mm');

        return view('pos.index', compact(
            'categories',
            'customers',
            'recentProducts',
            'allowNegativeStock',
            'maxCashierDiscount',
            'receiptWidth'
        ));
    }

    /**
     * Fast product lookup for POS counter search
     */
    public function search(Request $request)
    {
        $query = Product::with(['category', 'unit'])->where('is_active', true);

        if ($request->filled('q')) {
            $search = strtolower(trim($request->q));
            $query->where('normalized_name', 'like', "%{$search}%");
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('name')->take(20)->get()->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'price' => (float) $p->selling_price,
                'stock' => (float) $p->stock_quantity,
                'unit' => $p->unit->symbol ?? 'pcs',
                'allow_decimals' => (bool) ($p->unit->allow_decimals ?? false),
                'category' => $p->category->name ?? 'General',
                'is_low_stock' => $p->isLowStock(),
                'is_out_of_stock' => $p->isOutOfStock(),
            ];
        });

        return response()->json($products);
    }

    /**
     * Complete POS sale transaction
     */
    public function store(Request $request)
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'payment_method' => ['required', 'in:cash,telebirr,bank_transfer,credit,split'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'client_uuid' => ['required', 'string'],
        ]);

        try {
            $sale = $this->saleService->processSale($request->all(), auth()->user());

            return response()->json([
                'success' => true,
                'message' => "Sale #{$sale->invoice_number} completed successfully.",
                'sale_id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'grand_total' => $sale->grand_total,
                'paid_amount' => $sale->paid_amount,
                'change_amount' => $sale->change_amount,
                'receipt_url' => route('sales.receipt', $sale->id),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
