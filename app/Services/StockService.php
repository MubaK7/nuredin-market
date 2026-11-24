<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Record a verified stock movement and atomically update the product stock quantity.
     *
     * @param Product $product
     * @param string $type ('sale', 'purchase', 'adjustment_add', 'adjustment_sub', 'damaged', 'expired', 'initial_stock', 'void_sale')
     * @param float $quantity (positive for addition, negative for deduction)
     * @param string $reason
     * @param string|null $referenceType
     * @param int|null $referenceId
     * @param int|null $userId
     * @return StockMovement
     */
    public function recordMovement(
        Product $product,
        string $type,
        float $quantity,
        string $reason,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null
    ): StockMovement {
        return DB::transaction(function () use ($product, $type, $quantity, $reason, $referenceType, $referenceId, $userId) {
            // Lock row for update to prevent concurrent race conditions
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

            $stockBefore = (float) $lockedProduct->stock_quantity;
            $stockAfter = $stockBefore + $quantity;

            $lockedProduct->stock_quantity = $stockAfter;
            $lockedProduct->save();

            $movement = StockMovement::create([
                'product_id' => $lockedProduct->id,
                'type' => $type,
                'quantity' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reason' => $reason,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'user_id' => $userId ?? Auth::id() ?? 1,
            ]);

            return $movement;
        });
    }

    /**
     * Perform a manual inventory adjustment (addition, reduction, damaged, or expired).
     */
    public function adjustStock(Product $product, string $type, float $qty, string $reason): StockMovement
    {
        $qty = abs($qty);
        $delta = in_array($type, ['adjustment_sub', 'damaged', 'expired']) ? -$qty : $qty;

        $movement = $this->recordMovement($product, $type, $delta, $reason);

        AuditLog::log(
            'stock_adjust',
            "Stock adjustment ({$type}) of {$delta} {$product->unit->symbol} for product {$product->name}. Reason: {$reason}",
            $product,
            ['stock' => $movement->stock_before],
            ['stock' => $movement->stock_after]
        );

        return $movement;
    }
}
