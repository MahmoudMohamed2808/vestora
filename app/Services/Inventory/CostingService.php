<?php

namespace App\Services\Inventory;

use App\Models\Branch;
use App\Models\CostAdjustment;
use App\Models\GoodsReceipt;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Company-wide moving weighted average costing.
 *
 * Rounding: every average is rounded to 4 decimal places, matching the
 * precision of product_variants.average_cost. The formula is evaluated at full
 * floating-point precision and rounded once at the end with PHP's round(),
 * which rounds halves away from zero. Keeping a single rounding step makes
 * repeated receipts deterministic instead of accumulating drift. Adjustment
 * amounts and stock valuations (currency values) are rounded to 2 decimals.
 *
 * Transfers move quantity at the existing company-wide average and never call
 * this service, so they never change average_cost.
 */
class CostingService
{
    /**
     * Moving weighted average, calculated company-wide.
     * Call BEFORE the receipt's stock is increased, so the existing quantity is correct:
     *   newAvg = (existingQty * currentAvg + acceptedQty * unitCost) / (existingQty + acceptedQty)
     * existingQty = sum(on_hand) of the variant across all warehouses.
     *
     * Also updates last_purchase_cost and product_supplier.last_cost. When the
     * supplier is known it is passed explicitly and only that link is updated;
     * otherwise every supplier link of the product records the latest cost.
     * A zero accepted quantity changes neither the average nor the last cost.
     */
    public function applyReceipt(ProductVariant $variant, int $acceptedQty, float $unitCost, ?Supplier $supplier = null): float
    {
        if ($acceptedQty < 0) {
            throw new InvalidArgumentException('The accepted quantity cannot be negative.');
        }

        if ($unitCost < 0) {
            throw new InvalidArgumentException('The unit cost cannot be negative.');
        }

        return DB::transaction(function () use ($variant, $acceptedQty, $unitCost, $supplier): float {
            $locked = ProductVariant::withTrashed()->whereKey($variant->getKey())->lockForUpdate()->firstOrFail();

            $existingQty = (int) StockLevel::query()
                ->where('product_variant_id', $locked->getKey())
                ->sum('on_hand');

            $oldAverage = (float) $locked->average_cost;
            $totalQty = $existingQty + $acceptedQty;

            $newAverage = $totalQty > 0
                ? round((($existingQty * $oldAverage) + ($acceptedQty * $unitCost)) / $totalQty, 4)
                : $oldAverage;

            $locked->average_cost = $newAverage;

            if ($acceptedQty > 0) {
                $locked->last_purchase_cost = round($unitCost, 4);
            }

            $locked->save();

            if ($acceptedQty > 0) {
                $this->updateSupplierCost($locked, $unitCost, $supplier);
            }

            return $newAverage;
        });
    }

    /**
     * Current average (used as the cost snapshot on sales and as the supplier-return value).
     */
    public function currentCost(ProductVariant $variant): float
    {
        $average = ProductVariant::withTrashed()
            ->whereKey($variant->getKey())
            ->value('average_cost');

        return round((float) $average, 4);
    }

    /**
     * Late invoice or price correction. Does NOT change old sales rows.
     *
     * The corrected units are revalued at $newUnitCost and the difference is
     * spread over the quantity still on hand:
     *   newAvg = oldAvg + (newUnitCost - oldAvg) * affectedQty / onHandQty
     * The value difference (newUnitCost - oldAvg) * affectedQty is stored on
     * the CostAdjustment as its own dated entry.
     */
    public function adjust(
        ProductVariant $variant, float $newUnitCost, int $affectedQty, string $reason,
        ?SupplierInvoice $invoice = null, ?GoodsReceipt $receipt = null, ?User $by = null,
    ): CostAdjustment {
        if ($newUnitCost < 0) {
            throw new InvalidArgumentException('The new unit cost cannot be negative.');
        }

        if ($affectedQty <= 0) {
            throw new InvalidArgumentException('The affected quantity must be greater than zero.');
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A reason is required for a cost adjustment.');
        }

        return DB::transaction(function () use ($variant, $newUnitCost, $affectedQty, $reason, $invoice, $receipt, $by): CostAdjustment {
            $locked = ProductVariant::withTrashed()->whereKey($variant->getKey())->lockForUpdate()->firstOrFail();

            $oldAverage = (float) $locked->average_cost;
            $onHandQty = (int) StockLevel::query()
                ->where('product_variant_id', $locked->getKey())
                ->sum('on_hand');

            $newAverage = $onHandQty > 0
                ? round($oldAverage + ((($newUnitCost - $oldAverage) * $affectedQty) / $onHandQty), 4)
                : $oldAverage;

            $locked->average_cost = $newAverage;
            $locked->save();

            return CostAdjustment::query()->create([
                'product_variant_id' => $locked->getKey(),
                'supplier_invoice_id' => $invoice?->getKey(),
                'goods_receipt_id' => $receipt?->getKey(),
                'old_average_cost' => round($oldAverage, 4),
                'new_average_cost' => $newAverage,
                'quantity_affected' => $affectedQty,
                'adjustment_amount' => round(($newUnitCost - $oldAverage) * $affectedQty, 2),
                'reason' => $reason,
                'created_by' => $this->userId($by, $invoice, $receipt),
                'applied_at' => now(),
            ]);
        });
    }

    /**
     * Valuation = sum(on_hand * average_cost), optionally per warehouse or branch.
     */
    public function stockValue(?Warehouse $warehouse = null, ?Branch $branch = null): float
    {
        $value = DB::table('stock_levels')
            ->join('product_variants', 'product_variants.id', '=', 'stock_levels.product_variant_id')
            ->when($warehouse !== null, fn ($query) => $query->where('stock_levels.warehouse_id', $warehouse->getKey()))
            ->when($branch !== null, fn ($query) => $query->whereIn(
                'stock_levels.warehouse_id',
                Warehouse::query()->where('branch_id', $branch->getKey())->select('id'),
            ))
            ->selectRaw('COALESCE(SUM(stock_levels.on_hand * product_variants.average_cost), 0) AS value')
            ->value('value');

        return round((float) $value, 2);
    }

    private function updateSupplierCost(ProductVariant $variant, float $unitCost, ?Supplier $supplier): void
    {
        $query = DB::table('product_supplier')
            ->where('product_id', $variant->product_id);

        if ($supplier !== null) {
            $query->where('supplier_id', $supplier->getKey());
        }

        $query->update([
            'last_cost' => round($unitCost, 4),
            'updated_at' => now(),
        ]);
    }

    private function userId(?User $by, ?SupplierInvoice $invoice, ?GoodsReceipt $receipt): int
    {
        $userId = $by?->getKey()
            ?? auth()->id()
            ?? $receipt?->received_by
            ?? $invoice?->approved_by;

        if ($userId === null) {
            throw new InvalidArgumentException('A user is required to record a cost adjustment.');
        }

        return (int) $userId;
    }
}
