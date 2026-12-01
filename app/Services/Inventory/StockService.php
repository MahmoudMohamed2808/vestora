<?php

namespace App\Services\Inventory;

use App\Enums\ReservationStatus;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\SaleItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\Warehouse;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /**
     * on_hand - reserved for one warehouse (0 if no row).
     */
    public function available(int|ProductVariant $variant, int|Warehouse $warehouse): int
    {
        $level = StockLevel::query()
            ->where('product_variant_id', $this->variantId($variant))
            ->where('warehouse_id', $this->warehouseId($warehouse))
            ->first();

        return $level === null ? 0 : max(0, $level->on_hand - $level->reserved);
    }

    /**
     * Sum of available across the branch's sellable warehouses.
     */
    public function availableAtBranch(int|ProductVariant $variant, int|Branch $branch): int
    {
        $warehouseIds = Warehouse::query()
            ->where('branch_id', $branch instanceof Branch ? $branch->getKey() : $branch)
            ->where('is_sellable', true)
            ->pluck('id');

        if ($warehouseIds->isEmpty()) {
            return 0;
        }

        return $this->sumAvailable($this->variantId($variant), $warehouseIds->all());
    }

    /**
     * Available across all warehouses flagged as online fulfillment.
     */
    public function availableOnline(int|ProductVariant $variant): int
    {
        $warehouseIds = Warehouse::query()
            ->where('is_sellable', true)
            ->whereHas('branch', fn ($query) => $query->where('is_online_fulfillment', true))
            ->pluck('id');

        if ($warehouseIds->isEmpty()) {
            return 0;
        }

        return $this->sumAvailable($this->variantId($variant), $warehouseIds->all());
    }

    /**
     * Batch form of available() for one warehouse: one query for a whole page.
     *
     * @param  array<int, int|string|ProductVariant>  $variantIds
     * @return array<int, int> variant id => available (0 when there is no row)
     */
    public function availableMany(array $variantIds, int|Warehouse $warehouse): array
    {
        $ids = $this->variantIds($variantIds);

        if ($ids === []) {
            return [];
        }

        $levels = StockLevel::query()
            ->where('warehouse_id', $this->warehouseId($warehouse))
            ->whereIn('product_variant_id', $ids)
            ->get(['product_variant_id', 'on_hand', 'reserved']);

        return $this->availabilityMap($ids, $levels);
    }

    /**
     * Batch form of availableAtBranch(), in one query.
     *
     * @param  array<int, int|string|ProductVariant>  $variantIds
     * @return array<int, int> variant id => available
     */
    public function availableAtBranchMany(array $variantIds, int|Branch $branch): array
    {
        $ids = $this->variantIds($variantIds);

        if ($ids === []) {
            return [];
        }

        $levels = StockLevel::query()
            ->join('warehouses', 'warehouses.id', '=', 'stock_levels.warehouse_id')
            ->where('warehouses.branch_id', $branch instanceof Branch ? $branch->getKey() : $branch)
            ->where('warehouses.is_sellable', true)
            ->whereIn('stock_levels.product_variant_id', $ids)
            ->get(['stock_levels.product_variant_id', 'stock_levels.on_hand', 'stock_levels.reserved']);

        return $this->availabilityMap($ids, $levels);
    }

    /**
     * Batch form of availableOnline(), in one query — used by listing pages.
     *
     * @param  array<int, int|string|ProductVariant>  $variantIds
     * @return array<int, int> variant id => available
     */
    public function availableOnlineMany(array $variantIds): array
    {
        $ids = $this->variantIds($variantIds);

        if ($ids === []) {
            return [];
        }

        $levels = StockLevel::query()
            ->join('warehouses', 'warehouses.id', '=', 'stock_levels.warehouse_id')
            ->join('branches', 'branches.id', '=', 'warehouses.branch_id')
            ->where('warehouses.is_sellable', true)
            ->where('branches.is_online_fulfillment', true)
            ->whereIn('stock_levels.product_variant_id', $ids)
            ->get(['stock_levels.product_variant_id', 'stock_levels.on_hand', 'stock_levels.reserved']);

        return $this->availabilityMap($ids, $levels);
    }

    /**
     * Add stock. Creates the stock_levels row if missing, writes the ledger row
     * with balance_after. $unitCost is stored on the movement for valuation.
     */
    public function increase(
        ProductVariant $variant, Warehouse $warehouse, int $qty, StockMovementType $type,
        ?Model $reference = null, ?float $unitCost = null, ?string $note = null,
    ): StockMovement {
        $this->assertPositiveQuantity($qty);

        return DB::transaction(function () use ($variant, $warehouse, $qty, $type, $reference, $unitCost, $note): StockMovement {
            $level = $this->lockOrCreateLevel($this->variantId($variant), $this->warehouseId($warehouse));

            $level->on_hand += $qty;
            $level->save();

            return $this->recordMovement(
                $variant, $warehouse, $type, $qty, $level->on_hand, $reference, $unitCost, $note,
            );
        });
    }

    /**
     * Remove stock. Locks the row, verifies available() >= $qty,
     * throws InsufficientStockException otherwise.
     * $allowNegative is only true for an explicit, permissioned override with a reason.
     */
    public function decrease(
        ProductVariant $variant, Warehouse $warehouse, int $qty, StockMovementType $type,
        ?Model $reference = null, ?float $unitCost = null, ?string $note = null, bool $allowNegative = false,
    ): StockMovement {
        $this->assertPositiveQuantity($qty);

        return DB::transaction(function () use ($variant, $warehouse, $qty, $type, $reference, $unitCost, $note, $allowNegative): StockMovement {
            $level = $this->lockOrCreateLevel($this->variantId($variant), $this->warehouseId($warehouse));
            $available = $level->on_hand - $level->reserved;

            if (! $allowNegative && $available < $qty) {
                throw new InsufficientStockException(
                    $this->variantId($variant),
                    $this->warehouseId($warehouse),
                    $qty,
                    max(0, $available),
                );
            }

            $level->on_hand -= $qty;
            $level->save();

            return $this->recordMovement(
                $variant, $warehouse, $type, -$qty, $level->on_hand, $reference, $unitCost, $note,
            );
        });
    }

    /**
     * Move on_hand into damaged (or back). Ledger type: damage.
     * A positive quantity moves stock into damaged; a negative quantity restores it.
     */
    public function markDamaged(ProductVariant $variant, Warehouse $warehouse, int $qty, ?Model $reference = null, ?string $note = null): StockMovement
    {
        if ($qty === 0) {
            throw new InvalidArgumentException('A damaged quantity cannot be zero.');
        }

        return DB::transaction(function () use ($variant, $warehouse, $qty, $reference, $note): StockMovement {
            $level = $this->lockOrCreateLevel($this->variantId($variant), $this->warehouseId($warehouse));

            if ($qty > 0) {
                $available = $level->on_hand - $level->reserved;

                if ($available < $qty) {
                    throw new InsufficientStockException(
                        $this->variantId($variant),
                        $this->warehouseId($warehouse),
                        $qty,
                        max(0, $available),
                    );
                }
            } elseif ($level->damaged < -$qty) {
                throw new InvalidArgumentException('Cannot restore more damaged stock than was recorded.');
            }

            $level->on_hand -= $qty;
            $level->damaged += $qty;
            $level->save();

            return $this->recordMovement(
                $variant, $warehouse, StockMovementType::Damage, -$qty, $level->on_hand, $reference, null, $note,
            );
        });
    }

    /**
     * Stocktake approval: set on_hand to counted quantity, ledger the signed difference.
     */
    public function adjustTo(ProductVariant $variant, Warehouse $warehouse, int $newOnHand, ?Model $reference, string $reason): StockMovement
    {
        if ($newOnHand < 0) {
            throw new InvalidArgumentException('The counted quantity cannot be negative.');
        }

        return DB::transaction(function () use ($variant, $warehouse, $newOnHand, $reference, $reason): StockMovement {
            $level = $this->lockOrCreateLevel($this->variantId($variant), $this->warehouseId($warehouse));

            if ($newOnHand < $level->reserved) {
                throw new InvalidArgumentException('The counted quantity cannot be below the reserved quantity.');
            }

            $difference = $newOnHand - $level->on_hand;

            $level->on_hand = $newOnHand;
            $level->last_counted_at = now();
            $level->save();

            return $this->recordMovement(
                $variant, $warehouse, StockMovementType::StocktakeAdjustment, $difference, $level->on_hand, $reference, null, $reason,
            );
        });
    }

    /**
     * Assert every line is available, before touching anything.
     * Lines: [['variant' => id, 'qty' => n], ...].
     */
    public function assertAvailable(Warehouse $warehouse, array $lines): void
    {
        $required = $this->requiredQuantities($lines);

        if ($required === []) {
            return;
        }

        DB::transaction(function () use ($warehouse, $required): void {
            $levels = StockLevel::query()
                ->where('warehouse_id', $this->warehouseId($warehouse))
                ->whereIn('product_variant_id', array_keys($required))
                ->orderBy('product_variant_id')
                ->orderBy('warehouse_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_variant_id');

            foreach ($required as $variantId => $qty) {
                $level = $levels->get($variantId);
                $available = $level === null ? 0 : max(0, $level->on_hand - $level->reserved);

                if ($available < $qty) {
                    throw new InsufficientStockException($variantId, $this->warehouseId($warehouse), $qty, $available);
                }
            }
        });
    }

    public function reserve(SaleItem $item, Warehouse $warehouse, int $qty, ?DateTimeInterface $expiresAt = null): StockReservation
    {
        $this->assertPositiveQuantity($qty);

        $expiresAt ??= now()->addMinutes((int) config('erp.reservation_ttl_minutes.online_payment', 30));

        return DB::transaction(function () use ($item, $warehouse, $qty, $expiresAt): StockReservation {
            $variantId = (int) $item->product_variant_id;
            $warehouseId = $this->warehouseId($warehouse);
            $level = $this->lockOrCreateLevel($variantId, $warehouseId);
            $available = $level->on_hand - $level->reserved;

            if ($available < $qty) {
                throw new InsufficientStockException($variantId, $warehouseId, $qty, max(0, $available));
            }

            $level->reserved += $qty;
            $level->save();

            return StockReservation::query()->create([
                'product_variant_id' => $variantId,
                'warehouse_id' => $warehouseId,
                'sale_item_id' => $item->getKey(),
                'quantity' => $qty,
                'status' => ReservationStatus::Active,
                'expires_at' => $expiresAt,
                'released_at' => null,
            ]);
        });
    }

    public function release(StockReservation $reservation, ReservationStatus $as = ReservationStatus::Released): void
    {
        if (! in_array($as, [ReservationStatus::Released, ReservationStatus::Expired], true)) {
            throw new InvalidArgumentException('A reservation can only be released or expired.');
        }

        DB::transaction(function () use ($reservation, $as): void {
            $locked = StockReservation::query()->whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::Active || ! $locked->status->canTransitionTo($as)) {
                return;
            }

            $level = $this->lockLevel((int) $locked->product_variant_id, (int) $locked->warehouse_id);

            if ($level !== null) {
                $level->reserved = max(0, $level->reserved - $locked->quantity);
                $level->save();
            }

            $locked->status = $as;
            $locked->released_at = now();
            $locked->save();
        });

        $reservation->refresh();
    }

    public function fulfillReservation(StockReservation $reservation): StockMovement
    {
        return DB::transaction(function () use ($reservation): StockMovement {
            $locked = StockReservation::query()->whereKey($reservation->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReservationStatus::Active) {
                throw new InvalidArgumentException('Only an active reservation can be fulfilled.');
            }

            $variantId = (int) $locked->product_variant_id;
            $warehouseId = (int) $locked->warehouse_id;
            $qty = (int) $locked->quantity;
            $level = $this->lockOrCreateLevel($variantId, $warehouseId);

            if ($level->reserved < $qty) {
                throw new InvalidArgumentException('The reservation does not match the reserved stock balance.');
            }

            if ($level->on_hand < $qty) {
                throw new InsufficientStockException($variantId, $warehouseId, $qty, max(0, $level->on_hand - $level->reserved));
            }

            $level->reserved -= $qty;
            $level->on_hand -= $qty;
            $level->save();

            $locked->status = ReservationStatus::Fulfilled;
            $locked->released_at = now();
            $locked->save();

            $variant = ProductVariant::withTrashed()->findOrFail($variantId);
            $warehouse = Warehouse::withTrashed()->findOrFail($warehouseId);
            $sale = SaleItem::query()->with('sale')->find($locked->sale_item_id)?->sale;

            $movement = $this->recordMovement(
                $variant, $warehouse, StockMovementType::Sale, -$qty, $level->on_hand, $sale, null, null,
            );

            $reservation->refresh();

            return $movement;
        });
    }

    public function releaseExpired(): int
    {
        $ids = StockReservation::query()
            ->expired()
            ->orderBy('product_variant_id')
            ->orderBy('warehouse_id')
            ->orderBy('id')
            ->pluck('id');

        $released = 0;

        foreach ($ids as $id) {
            $reservation = StockReservation::query()->find($id);

            if ($reservation === null) {
                continue;
            }

            $this->release($reservation, ReservationStatus::Expired);
            $released++;
        }

        return $released;
    }

    private function variantId(int|ProductVariant $variant): int
    {
        return $variant instanceof ProductVariant ? (int) $variant->getKey() : $variant;
    }

    /**
     * @param  array<int, int|string|ProductVariant>  $variantIds
     * @return array<int, int>
     */
    private function variantIds(array $variantIds): array
    {
        $ids = [];

        foreach ($variantIds as $id) {
            $id = $id instanceof ProductVariant ? (int) $id->getKey() : (int) $id;

            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * @param  array<int, int>  $ids
     * @param  Collection<int, StockLevel>  $levels
     * @return array<int, int>
     */
    private function availabilityMap(array $ids, Collection $levels): array
    {
        $map = array_fill_keys($ids, 0);

        foreach ($levels->groupBy('product_variant_id') as $variantId => $rows) {
            $map[(int) $variantId] = (int) $rows->sum(
                fn (StockLevel $row): int => max(0, $row->on_hand - $row->reserved),
            );
        }

        return $map;
    }

    private function warehouseId(int|Warehouse $warehouse): int
    {
        return $warehouse instanceof Warehouse ? (int) $warehouse->getKey() : $warehouse;
    }

    /**
     * @param  array<int, int>  $warehouseIds
     */
    private function sumAvailable(int $variantId, array $warehouseIds): int
    {
        return (int) StockLevel::query()
            ->where('product_variant_id', $variantId)
            ->whereIn('warehouse_id', $warehouseIds)
            ->get()
            ->sum(fn (StockLevel $level): int => max(0, $level->on_hand - $level->reserved));
    }

    private function lockLevel(int $variantId, int $warehouseId): ?StockLevel
    {
        return StockLevel::query()
            ->where('product_variant_id', $variantId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Lock the balance row, creating a zeroed one on first use. The insert is
     * ignored when a concurrent request has already created it.
     */
    private function lockOrCreateLevel(int $variantId, int $warehouseId): StockLevel
    {
        $level = $this->lockLevel($variantId, $warehouseId);

        if ($level !== null) {
            return $level;
        }

        StockLevel::query()->insertOrIgnore([
            'product_variant_id' => $variantId,
            'warehouse_id' => $warehouseId,
            'on_hand' => 0,
            'reserved' => 0,
            'damaged' => 0,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        return StockLevel::query()
            ->where('product_variant_id', $variantId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function recordMovement(
        ProductVariant $variant, Warehouse $warehouse, StockMovementType $type, int $quantity,
        int $balanceAfter, ?Model $reference, ?float $unitCost, ?string $note,
    ): StockMovement {
        $movement = new StockMovement([
            'product_variant_id' => $variant->getKey(),
            'warehouse_id' => $warehouse->getKey(),
            'type' => $type,
            'quantity' => $quantity,
            'balance_after' => $balanceAfter,
            'unit_cost' => $unitCost,
            'user_id' => auth()->id(),
            'note' => $note,
            'occurred_at' => now(),
        ]);

        if ($reference !== null) {
            $movement->reference()->associate($reference);
        }

        $movement->save();

        return $movement;
    }

    /**
     * @param  array<int, array{variant?: int|ProductVariant|string, qty?: int|string}>  $lines
     * @return array<int, int> variant id => quantity, ascending by variant id
     */
    private function requiredQuantities(array $lines): array
    {
        $required = [];

        foreach ($lines as $line) {
            $variant = $line['variant'] ?? null;
            $variantId = is_int($variant) || $variant instanceof ProductVariant
                ? $this->variantId($variant)
                : (int) $variant;
            $qty = (int) ($line['qty'] ?? 0);

            if ($variantId <= 0) {
                throw new InvalidArgumentException('Each line needs a valid variant id.');
            }

            if ($qty <= 0) {
                throw new InvalidArgumentException('Each line needs a positive quantity.');
            }

            $required[$variantId] = ($required[$variantId] ?? 0) + $qty;
        }

        ksort($required);

        return $required;
    }

    private function assertPositiveQuantity(int $qty): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('The quantity must be greater than zero.');
        }
    }
}
