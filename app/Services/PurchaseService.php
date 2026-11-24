<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseService
{
    protected StockService $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    /**
     * Create and record a purchase order, restock items, update purchase prices,
     * record any upfront payment, and update supplier accounts payable.
     *
     * @param array $data
     * @param int $userId
     * @return Purchase
     */
    public function createPurchase(array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $supplier = Supplier::lockForUpdate()->findOrFail($data['supplier_id']);

            if (empty($data['items']) || !is_array($data['items'])) {
                throw new InvalidArgumentException("At least one product item is required for a purchase.");
            }

            // Generate unique PO reference: PO-YYYYMMDD-XXXX
            $datePrefix = date('Ymd');
            $latestPurchaseToday = Purchase::where('reference_number', 'LIKE', "PO-{$datePrefix}-%")
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $nextSequence = 1;
            if ($latestPurchaseToday && preg_match('/-(\d{4})$/', $latestPurchaseToday->reference_number, $matches)) {
                $nextSequence = (int) $matches[1] + 1;
            }
            $referenceNumber = sprintf('PO-%s-%04d', $datePrefix, $nextSequence);

            // Compute totals
            $totalAmount = 0.00;
            $preparedItems = [];

            foreach ($data['items'] as $item) {
                $productId = (int) ($item['product_id'] ?? 0);
                $qty = (float) ($item['quantity'] ?? 0);
                $unitCost = (float) ($item['unit_cost'] ?? 0);

                if ($productId <= 0 || $qty <= 0 || $unitCost < 0) {
                    throw new InvalidArgumentException("Invalid product, quantity, or unit cost in purchase items.");
                }

                $product = Product::lockForUpdate()->findOrFail($productId);
                $subtotal = round($qty * $unitCost, 2);
                $totalAmount += $subtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => $subtotal,
                ];
            }

            $paidAmount = min(max(0.00, (float) ($data['paid_amount'] ?? 0.00)), $totalAmount);
            $dueAmount = round($totalAmount - $paidAmount, 2);

            $paymentStatus = 'unpaid';
            if ($dueAmount <= 0.00) {
                $paymentStatus = 'paid';
                $dueAmount = 0.00;
            } elseif ($paidAmount > 0.00) {
                $paymentStatus = 'partial';
            }

            // Create Purchase record
            $purchase = Purchase::create([
                'reference_number' => $referenceNumber,
                'supplier_id' => $supplier->id,
                'user_id' => $userId,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_status' => $paymentStatus,
                'status' => 'received',
                'purchase_date' => $data['purchase_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            // Save items, restock inventory, and update purchase_price on product
            foreach ($preparedItems as $prep) {
                $product = $prep['product'];
                $qty = $prep['quantity'];
                $unitCost = $prep['unit_cost'];
                $subtotal = $prep['subtotal'];

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => $subtotal,
                ]);

                // Update latest product purchase price
                $oldPurchasePrice = $product->purchase_price;
                $product->purchase_price = $unitCost;
                $product->save();

                // Atomically restock via StockService
                $this->stockService->recordMovement(
                    $product,
                    'purchase',
                    $qty,
                    "Restocked via {$purchase->reference_number} from {$supplier->name}",
                    Purchase::class,
                    $purchase->id,
                    $userId
                );
            }

            // If upfront payment was made, record SupplierPayment
            if ($paidAmount > 0.00) {
                $paymentMethod = $data['payment_method'] ?? 'cash';
                $payRef = $data['payment_reference'] ?? ('PAY-' . date('YmdHis'));

                SupplierPayment::create([
                    'supplier_id' => $supplier->id,
                    'purchase_id' => $purchase->id,
                    'amount' => $paidAmount,
                    'payment_method' => $paymentMethod,
                    'reference_number' => $payRef,
                    'payment_date' => $purchase->purchase_date,
                    'paid_by' => $userId,
                    'notes' => "Initial payment for purchase {$purchase->reference_number}",
                ]);
            }

            // If there is due amount, increment supplier's current debt (accounts payable)
            if ($dueAmount > 0.00) {
                $supplier->current_debt = (float) $supplier->current_debt + $dueAmount;
                $supplier->save();
            }

            AuditLog::log(
                'purchase_create',
                "Created purchase {$purchase->reference_number} from {$supplier->name} for ETB {$totalAmount}. Paid: ETB {$paidAmount}, Due: ETB {$dueAmount}.",
                $purchase,
                null,
                [
                    'reference' => $purchase->reference_number,
                    'total' => $totalAmount,
                    'paid' => $paidAmount,
                    'due' => $dueAmount,
                    'items_count' => count($preparedItems),
                ]
            );

            return $purchase->load(['supplier', 'items.product', 'payments']);
        });
    }
}
