<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaleService
{
    protected $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    /**
     * Generate sequential daily invoice number (e.g. INV-20261124-0001)
     */
    public function generateInvoiceNumber(): string
    {
        $todayPrefix = 'INV-' . Carbon::now('Africa/Addis_Ababa')->format('Ymd') . '-';
        
        $latestSale = Sale::where('invoice_number', 'like', "{$todayPrefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($latestSale) {
            $lastNumber = (int) substr($latestSale->invoice_number, strlen($todayPrefix));
            $nextNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNumber = '0001';
        }

        return $todayPrefix . $nextNumber;
    }

    /**
     * Process and complete a point-of-sale transaction
     *
     * @param array $data
     * @param User $cashier
     * @return Sale
     * @throws Exception
     */
    public function processSale(array $data, User $cashier): Sale
    {
        // 1. Idempotency Check: if client_uuid already completed, return existing record
        if (!empty($data['client_uuid'])) {
            $existing = Sale::where('client_uuid', $data['client_uuid'])->first();
            if ($existing) {
                return $existing;
            }
        }

        // 2. Validate items
        if (empty($data['items']) || !is_array($data['items'])) {
            throw new Exception("Cannot process sale: Cart contains no items.");
        }

        $allowNegativeStock = SystemSetting::get('allow_negative_stock', false);
        $maxCashierDiscount = (float) SystemSetting::get('max_cashier_discount', 5.0);

        return DB::transaction(function () use ($data, $cashier, $allowNegativeStock, $maxCashierDiscount) {
            $subtotal = 0.0;
            $itemsToProcess = [];

            // Lock and validate each product
            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);
                if (!$product) {
                    throw new Exception("Product ID #{$item['product_id']} not found in catalog.");
                }
                if (!$product->is_active) {
                    throw new Exception("Product '{$product->name}' is currently deactivated.");
                }

                $quantity = (float) $item['quantity'];
                if ($quantity <= 0) {
                    throw new Exception("Quantity for '{$product->name}' must be greater than zero.");
                }

                // Check stock availability
                if (!$allowNegativeStock && $product->stock_quantity < $quantity) {
                    $available = rtrim(rtrim(number_format($product->stock_quantity, 3), '0'), '.');
                    $symbol = $product->unit->symbol ?? 'pcs';
                    throw new Exception("Insufficient stock for '{$product->name}'. Requested {$quantity} {$symbol}, but only {$available} {$symbol} available.");
                }

                $unitPrice = (float) $product->selling_price;
                $unitCost = (float) $product->purchase_price;
                $lineSubtotal = round($unitPrice * $quantity, 2);
                $lineDiscount = round((float) ($item['discount'] ?? 0), 2);
                $lineTotal = round($lineSubtotal - $lineDiscount, 2);

                $subtotal += $lineSubtotal;

                $itemsToProcess[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $unitCost,
                    'subtotal' => $lineSubtotal,
                    'discount' => $lineDiscount,
                    'total' => $lineTotal,
                ];
            }

            // Calculate discounts
            $discountAmount = round((float) ($data['discount_amount'] ?? 0), 2);
            if ($discountAmount > 0) {
                $discountPercent = ($discountAmount / $subtotal) * 100;
                if ($cashier->isCashier() && $discountPercent > $maxCashierDiscount) {
                    throw new Exception("Discount ({$discountPercent}%) exceeds permitted cashier limit of {$maxCashierDiscount}%. Owner authorization required.");
                }
            }

            $taxAmount = 0.0; // Tax is off by default
            $grandTotal = round($subtotal - $discountAmount + $taxAmount, 2);

            // Handle Customer and Credit
            $customerId = $data['customer_id'] ?? null;
            $customer = null;
            if ($customerId) {
                $customer = Customer::lockForUpdate()->find($customerId);
            }

            // Parse Payments
            $paymentMethod = $data['payment_method'] ?? 'cash'; // cash, telebirr, bank_transfer, credit, split
            $payments = $data['payments'] ?? [];

            // If simple single payment passed
            if (empty($payments)) {
                $paidAmount = (float) ($data['paid_amount'] ?? $grandTotal);
                $payments = [
                    [
                        'payment_method' => $paymentMethod,
                        'amount' => $paymentMethod === 'credit' ? 0.0 : $paidAmount,
                        'reference_number' => $data['payment_reference'] ?? null,
                    ]
                ];
            }

            $totalPaid = 0.0;
            $creditAmount = 0.0;
            $formattedPayments = [];

            foreach ($payments as $p) {
                $method = $p['payment_method'];
                $amount = round((float) $p['amount'], 2);

                if ($method === 'credit') {
                    $creditAmount += $amount;
                } else {
                    $totalPaid += $amount;
                    if ($amount > 0) {
                        $formattedPayments[] = [
                            'payment_method' => $method,
                            'amount' => $amount,
                            'reference_number' => $p['reference_number'] ?? null,
                        ];
                    }
                }
            }

            // Determine credit required if total paid is less than grand total
            if ($paymentMethod === 'credit' || ($grandTotal > $totalPaid && $creditAmount == 0)) {
                $creditAmount = round($grandTotal - $totalPaid, 2);
            }

            if ($creditAmount > 0) {
                if (!$customer) {
                    throw new Exception("Credit sale cannot be completed without selecting a registered customer.");
                }
                if (!$customer->is_active) {
                    throw new Exception("Customer '{$customer->name}' is deactivated and cannot make credit purchases.");
                }
                if (!$customer->canTakeCredit($creditAmount)) {
                    $newTotalDebt = $customer->current_debt + $creditAmount;
                    throw new Exception("Credit exceeds limit for '{$customer->name}'. Current debt: ETB {$customer->current_debt}, Limit: ETB {$customer->credit_limit}, Attempted new total: ETB {$newTotalDebt}.");
                }
            }

            // Calculate change
            $changeAmount = 0.0;
            if ($totalPaid > $grandTotal) {
                $changeAmount = round($totalPaid - $grandTotal, 2);
                $actualPaidRecorded = $grandTotal;
            } else {
                $actualPaidRecorded = $totalPaid;
            }

            // Determine payment status
            if ($creditAmount <= 0 && $totalPaid >= $grandTotal) {
                $paymentStatus = 'paid';
            } elseif ($totalPaid > 0 && $creditAmount > 0) {
                $paymentStatus = 'partial';
            } else {
                $paymentStatus = 'unpaid';
            }

            // 3. Create Sale Record
            $invoiceNumber = $this->generateInvoiceNumber();
            $sale = Sale::create([
                'invoice_number' => $invoiceNumber,
                'user_id' => $cashier->id,
                'customer_id' => $customer ? $customer->id : null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'paid_amount' => $actualPaidRecorded,
                'change_amount' => $changeAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'status' => 'completed',
                'client_uuid' => $data['client_uuid'] ?? (string) Str::uuid(),
                'notes' => $data['notes'] ?? null,
            ]);

            // 4. Create Sale Items and Reduce Stock
            foreach ($itemsToProcess as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'unit_price' => $item['unit_price'],
                    'unit_cost' => $item['unit_cost'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                    'discount' => $item['discount'],
                    'total' => $item['total'],
                ]);

                // Record stock movement (deduction)
                $this->stockService->recordMovement(
                    $item['product'],
                    'sale',
                    -$item['quantity'],
                    "Sale invoice #{$sale->invoice_number}",
                    Sale::class,
                    $sale->id,
                    $cashier->id
                );
            }

            // 5. Create Payment Records
            foreach ($formattedPayments as $p) {
                SalePayment::create([
                    'sale_id' => $sale->id,
                    'payment_method' => $p['payment_method'],
                    'amount' => $p['amount'],
                    'reference_number' => $p['reference_number'] ?? null,
                    'user_id' => $cashier->id,
                ]);
            }

            // 6. Update Customer Credit Debt if applicable
            if ($creditAmount > 0 && $customer) {
                $customer->current_debt = (float) $customer->current_debt + $creditAmount;
                $customer->save();
            }

            AuditLog::log(
                'sale',
                "Completed sale #{$sale->invoice_number} for ETB {$sale->grand_total} ({$paymentMethod}) by {$cashier->name}",
                $sale
            );

            return $sale;
        });
    }

    /**
     * Void an existing completed sale and rollback its inventory and customer debt
     *
     * @param Sale $sale
     * @param string $reason
     * @param User $user
     * @return Sale
     * @throws Exception
     */
    public function voidSale(Sale $sale, string $reason, User $user): Sale
    {
        if ($sale->status !== 'completed') {
            throw new Exception("Only completed sales can be voided.");
        }

        return DB::transaction(function () use ($sale, $reason, $user) {
            $sale->load(['items.product', 'customer']);

            // 1. Reverse stock movements
            foreach ($sale->items as $item) {
                if ($item->product) {
                    $this->stockService->recordMovement(
                        $item->product,
                        'void_sale',
                        $item->quantity, // Add back stock
                        "Voided sale #{$sale->invoice_number}. Reason: {$reason}",
                        Sale::class,
                        $sale->id,
                        $user->id
                    );
                }
            }

            // 2. Reverse customer debt if this was a credit sale
            if ($sale->isCredit() && $sale->customer) {
                $unpaidAmount = (float) ($sale->grand_total - $sale->paid_amount);
                if ($unpaidAmount > 0) {
                    $sale->customer->current_debt = max(0, (float) $sale->customer->current_debt - $unpaidAmount);
                    $sale->customer->save();
                }
            }

            // 3. Mark sale as voided
            $sale->update([
                'status' => 'voided',
                'void_reason' => $reason,
                'voided_by' => $user->id,
                'voided_at' => Carbon::now('Africa/Addis_Ababa'),
            ]);

            AuditLog::log(
                'void_sale',
                "Voided sale #{$sale->invoice_number}. Reason: {$reason}",
                $sale,
                ['status' => 'completed'],
                ['status' => 'voided']
            );

            return $sale;
        });
    }
}
