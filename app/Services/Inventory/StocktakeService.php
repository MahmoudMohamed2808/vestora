<?php

namespace App\Services\Inventory;

use App\Enums\StocktakeStatus;
use App\Enums\StocktakeType;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Core\DocumentNumberService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class StocktakeService
{
    /**
     * Default maximum absolute variance value (EGP) a role can approve alone.
     * Roles outside this map (and below manager level) can only approve a
     * zero-value variance. An `erp.stocktake_variance_limits` entry, when
     * present, overrides these defaults.
     *
     * @var array<string, int|null>
     */
    private const VARIANCE_LIMITS = [
        'warehouse-keeper' => 1000,
        'branch-manager' => 10000,
    ];

    public function __construct(
        private StockService $stock,
        private CostingService $costing,
        private DocumentNumberService $numbers,
    ) {}

    /**
     * Create a draft stocktake header. Lines are created when counting starts
     * so the snapshot is taken at a single point in time.
     */
    public function create(Warehouse $warehouse, StocktakeType $type, User $by, ?Category $scope = null): Stocktake
    {
        return DB::transaction(fn (): Stocktake => Stocktake::query()->create([
            'number' => $this->numbers->next('stocktake'),
            'warehouse_id' => $warehouse->getKey(),
            'type' => $type,
            'category_id' => $scope?->getKey(),
            'status' => StocktakeStatus::Draft,
            'created_by' => $by->getKey(),
            'approved_by' => null,
            'started_at' => null,
            'approved_at' => null,
            'notes' => null,
        ])->load('items'));
    }

    /**
     * Start counting: snapshot on_hand for every variant in scope. The scope
     * is the whole catalog for a full stocktake, or one category when set.
     */
    public function start(Stocktake $stocktake): Stocktake
    {
        return DB::transaction(function () use ($stocktake): Stocktake {
            $locked = $this->lock($stocktake);
            $this->transition($locked, StocktakeStatus::Counting);

            $variants = $this->variantsInScope($locked);

            if ($variants->isEmpty()) {
                throw new InvalidArgumentException('No product variants are in scope for this stocktake.');
            }

            $warehouseId = (int) $locked->warehouse_id;
            $variantIds = $variants->pluck('id')->all();

            $onHand = StockLevel::query()
                ->where('warehouse_id', $warehouseId)
                ->whereIn('product_variant_id', $variantIds)
                ->pluck('on_hand', 'product_variant_id');

            $locked->items()->delete();

            $now = now();
            $rows = $variants->map(fn (ProductVariant $variant): array => [
                'stocktake_id' => $locked->getKey(),
                'product_variant_id' => $variant->getKey(),
                'system_quantity' => (int) ($onHand[$variant->getKey()] ?? 0),
                'counted_quantity' => null,
                'variance' => null,
                'variance_value' => null,
                'reason' => null,
                'counted_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('stocktake_items')->insert($chunk);
            }

            $locked->started_at = now();
            $locked->save();

            return $locked->load('items');
        });
    }

    public function recordCount(Stocktake $stocktake, ProductVariant $variant, int $counted, User $by): StocktakeItem
    {
        if ($counted < 0) {
            throw new InvalidArgumentException('The counted quantity cannot be negative.');
        }

        return DB::transaction(function () use ($stocktake, $variant, $counted, $by): StocktakeItem {
            $locked = $this->lock($stocktake);

            if ($locked->status !== StocktakeStatus::Counting) {
                throw new InvalidArgumentException('Counts can only be recorded while the stocktake is counting.');
            }

            $item = $this->itemFor($locked, $variant, true);

            $item->counted_quantity = $counted;
            $item->variance = null;
            $item->variance_value = null;
            $item->counted_by = $by->getKey();
            $item->save();

            return $item;
        });
    }

    /**
     * Record the explanation for a variance. Approval refuses any non-zero
     * variance without one.
     */
    public function recordReason(Stocktake $stocktake, ProductVariant $variant, string $reason): StocktakeItem
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A variance reason cannot be empty.');
        }

        return DB::transaction(function () use ($stocktake, $variant, $reason): StocktakeItem {
            $locked = $this->lock($stocktake);

            if (! in_array($locked->status, [StocktakeStatus::Counting, StocktakeStatus::Review], true)) {
                throw new InvalidArgumentException('Reasons can only be recorded before a stocktake is approved.');
            }

            $item = $this->itemFor($locked, $variant, true);
            $item->reason = $reason;
            $item->save();

            return $item;
        });
    }

    /**
     * Close the count sheet and value each variance at the current average cost.
     */
    public function submitForReview(Stocktake $stocktake): Stocktake
    {
        return DB::transaction(function () use ($stocktake): Stocktake {
            $locked = $this->lock($stocktake);
            $this->transition($locked, StocktakeStatus::Review);

            $items = $locked->items()->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException('A stocktake needs items before it can be submitted for review.');
            }

            $uncounted = $items->first(fn (StocktakeItem $item): bool => $item->counted_quantity === null);

            if ($uncounted !== null) {
                throw new InvalidArgumentException(
                    "Stocktake line {$uncounted->getKey()} has not been counted."
                );
            }

            $costs = $this->averageCosts($items);

            foreach ($items as $item) {
                $variance = (int) $item->counted_quantity - (int) $item->system_quantity;

                $item->variance = $variance;
                $item->variance_value = round($variance * $costs[(int) $item->product_variant_id], 2);
                $item->save();
            }

            $locked->save();

            return $locked->load('items');
        });
    }

    /**
     * Approve variances and post the adjustments. The stored variance is
     * measured against the snapshot, while StockService::adjustTo() compares
     * the counted quantity with live on_hand, so movements after the snapshot
     * are not applied twice and are not silently reversed for zero variances.
     */
    public function approve(Stocktake $stocktake, User $by): Stocktake
    {
        $this->authorize($by, 'approve-stocktake-variance');

        return DB::transaction(function () use ($stocktake, $by): Stocktake {
            $locked = $this->lock($stocktake);
            $this->transition($locked, StocktakeStatus::Approved);

            $items = $locked->items()->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException('A stocktake needs items before it can be approved.');
            }

            $costs = $this->averageCosts($items);
            $totalVarianceValue = 0.0;
            $variances = [];

            foreach ($items as $item) {
                if ($item->counted_quantity === null) {
                    throw new InvalidArgumentException(
                        "Stocktake line {$item->getKey()} has not been counted."
                    );
                }

                $variance = (int) $item->counted_quantity - (int) $item->system_quantity;

                if ($variance !== 0 && trim((string) $item->reason) === '') {
                    throw new InvalidArgumentException(
                        "A reason is required for the variance on stocktake line {$item->getKey()}."
                    );
                }

                if ($item->variance !== $variance || $item->variance_value === null) {
                    $item->variance = $variance;
                    $item->variance_value = round($variance * $costs[(int) $item->product_variant_id], 2);
                    $item->save();
                }

                $totalVarianceValue += abs((float) $item->variance_value);

                if ($variance !== 0) {
                    $variances[] = [$item, $variance];
                }
            }

            if (! $this->withinApprovalLimit($by, $totalVarianceValue)) {
                throw new AuthorizationException(
                    'The stocktake variance is above your approval limit and needs a manager.'
                );
            }

            $warehouse = Warehouse::withTrashed()->findOrFail($locked->warehouse_id);

            foreach ($variances as [$item, $variance]) {
                $variant = ProductVariant::withTrashed()->findOrFail($item->product_variant_id);

                $this->stock->adjustTo(
                    $variant, $warehouse, (int) $item->counted_quantity,
                    $locked, trim((string) $item->reason),
                );
            }

            $locked->approved_by = $by->getKey();
            $locked->approved_at = now();
            $locked->save();

            return $locked->load('items');
        });
    }

    public function cancel(Stocktake $stocktake, User $by): Stocktake
    {
        return DB::transaction(function () use ($stocktake): Stocktake {
            $locked = $this->lock($stocktake);
            $this->transition($locked, StocktakeStatus::Cancelled);
            $locked->save();

            return $locked->load('items');
        });
    }

    private function lock(Stocktake $stocktake): Stocktake
    {
        return Stocktake::query()->whereKey($stocktake->getKey())->lockForUpdate()->firstOrFail();
    }

    private function transition(Model $model, StocktakeStatus $to): void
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

    /**
     * @return Collection<int, ProductVariant>
     */
    private function variantsInScope(Stocktake $stocktake): Collection
    {
        return ProductVariant::query()
            ->when(
                $stocktake->category_id !== null,
                fn ($query) => $query->whereHas(
                    'product',
                    fn ($product) => $product->where('category_id', $stocktake->category_id),
                ),
            )
            ->orderBy('id')
            ->get();
    }

    private function itemFor(Stocktake $stocktake, ProductVariant $variant, bool $lock): StocktakeItem
    {
        $query = $stocktake->items()->where('product_variant_id', $variant->getKey());

        if ($lock) {
            $query->lockForUpdate();
        }

        $item = $query->first();

        if ($item === null) {
            throw new InvalidArgumentException(
                "Variant {$variant->getKey()} is not part of this stocktake."
            );
        }

        return $item;
    }

    /**
     * @param  Collection<int, StocktakeItem>  $items
     * @return array<int, float> variant id => average cost
     */
    private function averageCosts(Collection $items): array
    {
        $ids = $items->pluck('product_variant_id')->map(fn ($id): int => (int) $id)->unique()->all();

        return ProductVariant::withTrashed()
            ->whereIn('id', $ids)
            ->pluck('average_cost', 'id')
            ->map(fn ($cost): float => round((float) $cost, 4))
            ->all();
    }

    private function withinApprovalLimit(User $user, float $varianceValue): bool
    {
        $limit = $this->approvalLimit($user);

        return $limit === null || $varianceValue <= $limit;
    }

    private function approvalLimit(User $user): ?float
    {
        if ($user->hasAnyRole(['super-admin', 'owner', 'admin'])) {
            return null;
        }

        foreach (['branch-manager', 'warehouse-keeper'] as $role) {
            if ($user->hasRole($role)) {
                $limit = config('erp.stocktake_variance_limits.'.$role, self::VARIANCE_LIMITS[$role]);

                return $limit === null ? null : (float) $limit;
            }
        }

        return 0.0;
    }
}
