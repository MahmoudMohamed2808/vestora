<?php

namespace App\Services\Purchasing;

use App\Enums\StockMovementType;
use App\Enums\SupplierReturnStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\GoodsReceipt;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Core\DocumentNumberService;
use App\Services\Inventory\CostingService;
use App\Services\Inventory\StockService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SupplierReturnService
{
    public function __construct(
        private StockService $stock,
        private CostingService $costing,
        private DocumentNumberService $numbers,
        private SupplierBillingService $billing,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    public function create(Supplier $supplier, Warehouse $warehouse, array $lines, User $by, ?GoodsReceipt $receipt = null, ?string $reason = null): SupplierReturn
    {
        if ($lines === []) {
            throw new InvalidArgumentException('A supplier return needs at least one line.');
        }

        return DB::transaction(function () use ($supplier, $warehouse, $lines, $by, $receipt, $reason): SupplierReturn {
            if ($receipt !== null) {
                $lockedReceipt = GoodsReceipt::query()->whereKey($receipt->getKey())->firstOrFail();

                if ((int) $lockedReceipt->supplier_id !== (int) $supplier->getKey()) {
                    throw new InvalidArgumentException('The goods receipt belongs to another supplier.');
                }
            }

            $return = SupplierReturn::query()->create([
                'number' => $this->numbers->next('supplier_return'),
                'supplier_id' => $supplier->getKey(),
                'warehouse_id' => $warehouse->getKey(),
                'goods_receipt_id' => $receipt?->getKey(),
                'status' => SupplierReturnStatus::Draft,
                'reason' => $reason,
                'total_value' => 0,
                'credit_note_number' => null,
                'credit_amount' => null,
                'created_by' => $by->getKey(),
                'approved_by' => null,
                'approved_at' => null,
                'shipped_at' => null,
                'settled_at' => null,
            ]);

            $seen = [];

            foreach ($lines as $line) {
                $variant = $this->variantFromLine($line);

                if (isset($seen[$variant->getKey()])) {
                    throw new InvalidArgumentException(
                        "Variant {$variant->getKey()} appears more than once in the supplier return."
                    );
                }

                $seen[$variant->getKey()] = true;
                $quantity = (int) ($line['quantity'] ?? 0);

                if ($quantity <= 0) {
                    throw new InvalidArgumentException('Each supplier return line needs a positive quantity.');
                }

                $return->items()->create([
                    'product_variant_id' => $variant->getKey(),
                    'quantity' => $quantity,
                    'unit_cost' => $this->costing->currentCost($variant),
                    'reason' => $line['reason'] ?? $reason,
                ]);
            }

            $this->recalculateTotal($return);

            return $return->load('items');
        });
    }

    public function approve(SupplierReturn $return, User $by): SupplierReturn
    {
        $this->authorize($by, 'approve-supplier-return');

        return DB::transaction(function () use ($return, $by): SupplierReturn {
            $locked = SupplierReturn::query()->whereKey($return->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, SupplierReturnStatus::Approved);

            $locked->approved_by = $by->getKey();
            $locked->approved_at = now();
            $locked->save();

            $return->refresh();

            return $locked->load('items');
        });
    }

    /**
     * Value the return at the CURRENT average cost and remove the stock.
     * The company-wide average cost itself does not change.
     */
    public function ship(SupplierReturn $return, User $by): SupplierReturn
    {
        return DB::transaction(function () use ($return): SupplierReturn {
            $locked = SupplierReturn::query()->whereKey($return->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, SupplierReturnStatus::Shipped);

            $items = $locked->items()->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException('A supplier return needs at least one line before shipping.');
            }

            $warehouse = Warehouse::withTrashed()->findOrFail($locked->warehouse_id);

            $this->stock->assertAvailable($warehouse, $items->map(fn ($item): array => [
                'variant' => $item->product_variant_id,
                'qty' => $item->quantity,
            ])->all());

            $totalValue = 0.0;

            foreach ($items as $item) {
                $variant = ProductVariant::withTrashed()->findOrFail($item->product_variant_id);
                $currentCost = $this->costing->currentCost($variant);

                $item->unit_cost = $currentCost;
                $item->save();

                $totalValue += (int) $item->quantity * $currentCost;

                $this->stock->decrease(
                    $variant,
                    $warehouse,
                    (int) $item->quantity,
                    StockMovementType::SupplierReturn,
                    $locked,
                    $currentCost,
                    "Supplier return {$locked->number}",
                );
            }

            $locked->total_value = round($totalValue, 2);
            $locked->shipped_at = now();
            $locked->save();

            $return->refresh();

            return $locked->load('items');
        });
    }

    /**
     * Record the supplier credit. A difference from the return valuation is
     * posted as a separate CostAdjustment, never by editing past documents.
     */
    public function settle(SupplierReturn $return, string $creditNoteNumber, float $creditAmount, User $by): SupplierReturn
    {
        $creditNoteNumber = trim($creditNoteNumber);

        if ($creditNoteNumber === '') {
            throw new InvalidArgumentException('A credit note number is required.');
        }

        $creditAmount = round($creditAmount, 2);

        if ($creditAmount < 0) {
            throw new InvalidArgumentException('A credit amount cannot be negative.');
        }

        return DB::transaction(function () use ($return, $creditNoteNumber, $creditAmount, $by): SupplierReturn {
            $locked = SupplierReturn::query()->whereKey($return->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, SupplierReturnStatus::Settled);

            $items = $locked->items()->orderBy('id')->get();
            $totalValue = (float) $locked->total_value;
            $difference = round($creditAmount - $totalValue, 2);

            $locked->credit_note_number = $creditNoteNumber;
            $locked->credit_amount = $creditAmount;
            $locked->settled_at = now();
            $locked->save();

            if (abs($difference) >= 0.005 && $items->isNotEmpty()) {
                $this->postSettlementAdjustments($locked, $items, $difference, $totalValue, $by);
            }

            $this->billing->refreshSupplierBalance(Supplier::query()->findOrFail($locked->supplier_id));

            $return->refresh();

            return $locked->load('items');
        });
    }

    public function cancel(SupplierReturn $return, User $by): SupplierReturn
    {
        return DB::transaction(function () use ($return): SupplierReturn {
            $locked = SupplierReturn::query()->whereKey($return->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [SupplierReturnStatus::Draft, SupplierReturnStatus::Approved], true)) {
                throw new InvalidArgumentException('Only a draft or approved supplier return can be cancelled.');
            }

            $this->transition($locked, SupplierReturnStatus::Cancelled);
            $locked->save();

            $return->refresh();

            return $locked->load('items');
        });
    }

    /**
     * @param  Collection<int, SupplierReturnItem>  $items
     */
    private function postSettlementAdjustments(
        SupplierReturn $return, Collection $items, float $difference, float $totalValue, User $by,
    ): void {
        $remaining = $difference;
        $lastIndex = $items->count() - 1;

        foreach ($items as $index => $item) {
            $quantity = (int) $item->quantity;

            if ($quantity <= 0) {
                continue;
            }

            $itemValue = round($quantity * (float) $item->unit_cost, 2);

            $itemDifference = $index === $lastIndex
                ? $remaining
                : round($difference * ($totalValue > 0 ? $itemValue / $totalValue : 1 / $items->count()), 2);

            $remaining = round($remaining - $itemDifference, 2);

            $creditedValue = max(0, $itemValue + $itemDifference);
            $newUnitCost = round($creditedValue / $quantity, 4);

            $variant = ProductVariant::withTrashed()->find($item->product_variant_id);

            if ($variant === null) {
                continue;
            }

            $this->costing->adjust(
                $variant,
                $newUnitCost,
                $quantity,
                "Supplier return {$return->number} settlement variance",
                null,
                null,
                $by,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function variantFromLine(array $line): ProductVariant
    {
        $variant = $line['variant'] ?? null;

        if ($variant instanceof ProductVariant) {
            return $variant;
        }

        $id = (int) $variant;

        if ($id <= 0) {
            throw new InvalidArgumentException('Each line needs a valid variant.');
        }

        return ProductVariant::withTrashed()->findOrFail($id);
    }

    private function recalculateTotal(SupplierReturn $return): void
    {
        $items = $return->items()->orderBy('id')->get();

        $return->total_value = round(
            $items->sum(fn ($item): float => (int) $item->quantity * (float) $item->unit_cost),
            2,
        );
        $return->save();
    }

    private function transition(Model $model, \BackedEnum $to): void
    {
        if (! $model->status->canTransitionTo($to)) {
            throw InvalidStatusTransitionException::for($model, $model->status, $to);
        }

        $model->status = $to;
    }

    private function authorize(User $user, string $permission): void
    {
        Gate::forUser($user)->authorize($permission);
    }
}
