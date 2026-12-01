<?php

use App\Enums\ReservationStatus;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\DB;

function stockService(): StockService
{
    return app(StockService::class);
}

/**
 * @return array{0: ProductVariant, 1: Warehouse}
 */
function stockVariantWarehouse(): array
{
    return [
        ProductVariant::factory()->create(),
        Warehouse::factory()->create(),
    ];
}

function stockLevelOf(ProductVariant $variant, Warehouse $warehouse): StockLevel
{
    return StockLevel::query()
        ->where('product_variant_id', $variant->id)
        ->where('warehouse_id', $warehouse->id)
        ->firstOrFail();
}

it('reports zero availability when a variant has no stock row', function () {
    [$variant, $warehouse] = stockVariantWarehouse();

    expect(stockService()->available($variant, $warehouse))->toBe(0);
});

it('reports on hand minus reserved for one warehouse', function () {
    [$variant, $warehouse] = stockVariantWarehouse();

    StockLevel::factory()->create([
        'product_variant_id' => $variant->id,
        'warehouse_id' => $warehouse->id,
        'on_hand' => 10,
        'reserved' => 4,
    ]);

    expect(stockService()->available($variant, $warehouse))->toBe(6);
});

it('sums availability across the branch sellable warehouses and online fulfillment branches', function () {
    $onlineBranch = Branch::factory()->create(['is_online_fulfillment' => true]);
    $offlineBranch = Branch::factory()->create(['is_online_fulfillment' => false]);

    $onlineSellable = Warehouse::factory()->create([
        'branch_id' => $onlineBranch->id,
        'is_sellable' => true,
    ]);
    $offlineSellable = Warehouse::factory()->create([
        'branch_id' => $offlineBranch->id,
        'is_sellable' => true,
    ]);
    $onlineNotSellable = Warehouse::factory()->create([
        'branch_id' => $onlineBranch->id,
        'is_sellable' => false,
    ]);

    $variant = ProductVariant::factory()->create();
    $service = stockService();

    $service->increase($variant, $onlineSellable, 5, StockMovementType::OpeningBalance);
    $service->increase($variant, $offlineSellable, 4, StockMovementType::OpeningBalance);
    $service->increase($variant, $onlineNotSellable, 3, StockMovementType::OpeningBalance);

    expect($service->availableAtBranch($variant, $onlineBranch))->toBe(5)
        ->and($service->availableAtBranch($variant, $offlineBranch))->toBe(4)
        ->and($service->availableOnline($variant))->toBe(5);
});

it('returns batch warehouse availability for many variants in one query', function () {
    $warehouse = Warehouse::factory()->create();
    $otherWarehouse = Warehouse::factory()->create();
    $variants = ProductVariant::factory()->count(3)->create();

    StockLevel::factory()->create([
        'product_variant_id' => $variants[0]->id,
        'warehouse_id' => $warehouse->id,
        'on_hand' => 10,
        'reserved' => 4,
    ]);

    StockLevel::factory()->create([
        'product_variant_id' => $variants[2]->id,
        'warehouse_id' => $otherWarehouse->id,
        'on_hand' => 7,
        'reserved' => 2,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $map = stockService()->availableMany($variants->pluck('id')->all(), $warehouse);

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($map)->toBe([
        $variants[0]->id => 6,
        $variants[1]->id => 0,
        $variants[2]->id => 0,
    ])->and($queries)->toHaveCount(1);
});

it('returns batch branch and online availability in one query each', function () {
    $onlineBranch = Branch::factory()->create(['is_online_fulfillment' => true]);
    $warehouse = Warehouse::factory()->create([
        'branch_id' => $onlineBranch->id,
        'is_sellable' => true,
    ]);
    $notSellable = Warehouse::factory()->create([
        'branch_id' => $onlineBranch->id,
        'is_sellable' => false,
    ]);
    $offlineBranch = Branch::factory()->create(['is_online_fulfillment' => false]);
    $offlineWarehouse = Warehouse::factory()->create([
        'branch_id' => $offlineBranch->id,
        'is_sellable' => true,
    ]);
    $variants = ProductVariant::factory()->count(2)->create();

    StockLevel::factory()->create([
        'product_variant_id' => $variants[0]->id,
        'warehouse_id' => $warehouse->id,
        'on_hand' => 8,
        'reserved' => 3,
    ]);
    StockLevel::factory()->create([
        'product_variant_id' => $variants[0]->id,
        'warehouse_id' => $notSellable->id,
        'on_hand' => 4,
        'reserved' => 0,
    ]);
    StockLevel::factory()->create([
        'product_variant_id' => $variants[1]->id,
        'warehouse_id' => $offlineWarehouse->id,
        'on_hand' => 6,
        'reserved' => 0,
    ]);

    $ids = $variants->pluck('id')->all();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $branchMap = stockService()->availableAtBranchMany($ids, $onlineBranch);
    $branchQueries = count(DB::getQueryLog());

    DB::flushQueryLog();

    $onlineMap = stockService()->availableOnlineMany($ids);
    $onlineQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($branchMap)->toBe([$variants[0]->id => 5, $variants[1]->id => 0])
        ->and($onlineMap)->toBe([$variants[0]->id => 5, $variants[1]->id => 0])
        ->and($branchQueries)->toBe(1)
        ->and($onlineQueries)->toBe(1);
});

it('creates the stock row and records a signed ledger movement on increase', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $sale = Sale::factory()->create();

    $movement = stockService()->increase(
        $variant, $warehouse, 25, StockMovementType::PurchaseReceipt, $sale, 42.5, 'First delivery',
    );

    $level = stockLevelOf($variant, $warehouse);

    expect($level->on_hand)->toBe(25)
        ->and($level->reserved)->toBe(0)
        ->and($movement->quantity)->toBe(25)
        ->and($movement->balance_after)->toBe(25)
        ->and($movement->type)->toBe(StockMovementType::PurchaseReceipt)
        ->and($movement->unit_cost)->toBe('42.5000')
        ->and($movement->reference_type)->toBe('sale')
        ->and($movement->reference_id)->toBe($sale->id)
        ->and($movement->note)->toBe('First delivery');
});

it('decreases stock and writes a negative movement', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $service = stockService();

    $service->increase($variant, $warehouse, 10, StockMovementType::OpeningBalance);

    $movement = $service->decrease($variant, $warehouse, 4, StockMovementType::Sale);

    expect(stockLevelOf($variant, $warehouse)->on_hand)->toBe(6)
        ->and($movement->quantity)->toBe(-4)
        ->and($movement->balance_after)->toBe(6);
});

it('throws when decreasing more than available, leaving the balance untouched', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $service = stockService();

    $service->increase($variant, $warehouse, 5, StockMovementType::OpeningBalance);

    try {
        $service->decrease($variant, $warehouse, 6, StockMovementType::Sale);
        $this->fail('Expected an InsufficientStockException.');
    } catch (InsufficientStockException $exception) {
        expect($exception->variantId)->toBe($variant->id)
            ->and($exception->warehouseId)->toBe($warehouse->id)
            ->and($exception->requested)->toBe(6)
            ->and($exception->available)->toBe(5);
    }

    expect(stockLevelOf($variant, $warehouse)->on_hand)->toBe(5)
        ->and(StockMovement::query()->count())->toBe(1);
});

it('protects reserved stock from a decrease', function () {
    [$variant, $warehouse] = stockVariantWarehouse();

    StockLevel::factory()->create([
        'product_variant_id' => $variant->id,
        'warehouse_id' => $warehouse->id,
        'on_hand' => 5,
        'reserved' => 3,
    ]);

    expect(fn () => stockService()->decrease($variant, $warehouse, 3, StockMovementType::Sale))
        ->toThrow(InsufficientStockException::class);
});

it('allows a negative balance only with the explicit override', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $service = stockService();

    $service->increase($variant, $warehouse, 1, StockMovementType::OpeningBalance);

    $movement = $service->decrease(
        $variant, $warehouse, 3, StockMovementType::ManualAdjustment,
        note: 'Correction approved by the manager', allowNegative: true,
    );

    expect(stockLevelOf($variant, $warehouse)->on_hand)->toBe(-2)
        ->and($movement->balance_after)->toBe(-2);
});

it('moves stock into damaged and restores it', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $service = stockService();

    $service->increase($variant, $warehouse, 10, StockMovementType::OpeningBalance);

    $damage = $service->markDamaged($variant, $warehouse, 3, null, 'Torn fabric');
    $level = stockLevelOf($variant, $warehouse);

    expect($level->on_hand)->toBe(7)
        ->and($level->damaged)->toBe(3)
        ->and($damage->quantity)->toBe(-3)
        ->and($damage->balance_after)->toBe(7)
        ->and($damage->type)->toBe(StockMovementType::Damage);

    $restore = $service->markDamaged($variant, $warehouse, -1, null, 'Repaired');
    $level->refresh();

    expect($level->on_hand)->toBe(8)
        ->and($level->damaged)->toBe(2)
        ->and($restore->quantity)->toBe(1)
        ->and($restore->balance_after)->toBe(8);
});

it('refuses to restore more damaged stock than recorded', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $service = stockService();

    $service->increase($variant, $warehouse, 10, StockMovementType::OpeningBalance);

    expect(fn () => $service->markDamaged($variant, $warehouse, -1))
        ->toThrow(InvalidArgumentException::class);
});

it('sets a stocktake balance and ledgers the signed difference', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $service = stockService();

    $service->increase($variant, $warehouse, 10, StockMovementType::OpeningBalance);

    $movement = $service->adjustTo($variant, $warehouse, 7, null, 'Short by three');
    $level = stockLevelOf($variant, $warehouse);

    expect($level->on_hand)->toBe(7)
        ->and($level->last_counted_at)->not->toBeNull()
        ->and($movement->quantity)->toBe(-3)
        ->and($movement->balance_after)->toBe(7)
        ->and($movement->type)->toBe(StockMovementType::StocktakeAdjustment)
        ->and($movement->note)->toBe('Short by three');
});

it('asserts every line before stock is touched and aggregates duplicate lines', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    [$otherVariant] = stockVariantWarehouse();
    $service = stockService();

    $service->increase($variant, $warehouse, 5, StockMovementType::OpeningBalance);

    $service->assertAvailable($warehouse, [
        ['variant' => $variant->id, 'qty' => 2],
        ['variant' => $variant->id, 'qty' => 3],
    ]);

    expect(fn () => $service->assertAvailable($warehouse, [
        ['variant' => $variant->id, 'qty' => 4],
        ['variant' => $otherVariant->id, 'qty' => 1],
    ]))->toThrow(InsufficientStockException::class);
});

it('reserves stock without changing on hand and releases it back', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $item = SaleItem::factory()->create(['product_variant_id' => $variant->id]);
    $service = stockService();

    $service->increase($variant, $warehouse, 10, StockMovementType::OpeningBalance);
    $movementsBefore = StockMovement::query()->count();

    $reservation = $service->reserve($item, $warehouse, 3);

    $level = stockLevelOf($variant, $warehouse);

    expect($level->on_hand)->toBe(10)
        ->and($level->reserved)->toBe(3)
        ->and($service->available($variant, $warehouse))->toBe(7)
        ->and($reservation->status)->toBe(ReservationStatus::Active)
        ->and($reservation->expires_at)->not->toBeNull()
        ->and(StockMovement::query()->count())->toBe($movementsBefore);

    $service->release($reservation);

    $level->refresh();
    $reservation->refresh();

    expect($level->on_hand)->toBe(10)
        ->and($level->reserved)->toBe(0)
        ->and($reservation->status)->toBe(ReservationStatus::Released)
        ->and($reservation->released_at)->not->toBeNull();
});

it('refuses to reserve more than is available', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $item = SaleItem::factory()->create(['product_variant_id' => $variant->id]);
    $service = stockService();

    $service->increase($variant, $warehouse, 2, StockMovementType::OpeningBalance);

    expect(fn () => $service->reserve($item, $warehouse, 3))
        ->toThrow(InsufficientStockException::class);

    expect(stockLevelOf($variant, $warehouse)->reserved)->toBe(0)
        ->and(StockReservation::query()->count())->toBe(0);
});

it('fulfils a reservation by reducing reserved and on hand in one movement', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $item = SaleItem::factory()->create(['product_variant_id' => $variant->id]);
    $service = stockService();

    $service->increase($variant, $warehouse, 10, StockMovementType::OpeningBalance);
    $reservation = $service->reserve($item, $warehouse, 4);

    $movement = $service->fulfillReservation($reservation);

    $level = stockLevelOf($variant, $warehouse);
    $reservation->refresh();

    expect($level->on_hand)->toBe(6)
        ->and($level->reserved)->toBe(0)
        ->and($service->available($variant, $warehouse))->toBe(6)
        ->and($reservation->status)->toBe(ReservationStatus::Fulfilled)
        ->and($movement->quantity)->toBe(-4)
        ->and($movement->balance_after)->toBe(6)
        ->and($movement->type)->toBe(StockMovementType::Sale)
        ->and($movement->reference_type)->toBe('sale')
        ->and($movement->reference_id)->toBe($item->sale_id);
});

it('releases only expired active reservations', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $items = SaleItem::factory()->count(2)->create(['product_variant_id' => $variant->id]);
    $service = stockService();

    $service->increase($variant, $warehouse, 10, StockMovementType::OpeningBalance);

    $expired = $service->reserve($items[0], $warehouse, 2, now()->subMinute());
    $active = $service->reserve($items[1], $warehouse, 3, now()->addHour());

    expect($service->releaseExpired())->toBe(1);

    $expired->refresh();
    $active->refresh();

    expect($expired->status)->toBe(ReservationStatus::Expired)
        ->and($active->status)->toBe(ReservationStatus::Active)
        ->and(stockLevelOf($variant, $warehouse)->reserved)->toBe(3);
});

it('lets exactly one of two competing decreases take the last unit', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $service = stockService();

    $service->increase($variant, $warehouse, 1, StockMovementType::OpeningBalance);

    $succeeded = 0;
    $failed = 0;

    // SQLite serialises writers, so the second call observes the committed
    // balance just as it would after waiting for lockForUpdate on MySQL.
    foreach ([1, 2] as $attempt) {
        try {
            $service->decrease($variant, $warehouse, 1, StockMovementType::Sale);
            $succeeded++;
        } catch (InsufficientStockException) {
            $failed++;
        }
    }

    expect($succeeded)->toBe(1)
        ->and($failed)->toBe(1)
        ->and(stockLevelOf($variant, $warehouse)->on_hand)->toBe(0)
        ->and(StockMovement::query()->where('type', StockMovementType::Sale)->count())->toBe(1);
});

it('rejects zero quantities but allows a zero-count stocktake', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $item = SaleItem::factory()->create(['product_variant_id' => $variant->id]);
    $service = stockService();

    expect(fn () => $service->increase($variant, $warehouse, 0, StockMovementType::OpeningBalance))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $service->decrease($variant, $warehouse, 0, StockMovementType::Sale))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $service->markDamaged($variant, $warehouse, 0))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $service->reserve($item, $warehouse, 0))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $service->assertAvailable($warehouse, [['variant' => $variant->id, 'qty' => 0]]))
        ->toThrow(InvalidArgumentException::class);

    $movement = $service->adjustTo($variant, $warehouse, 0, null, 'Empty shelf');

    expect($movement->quantity)->toBe(0)
        ->and($movement->balance_after)->toBe(0)
        ->and(stockLevelOf($variant, $warehouse)->on_hand)->toBe(0)
        ->and(StockMovement::query()->count())->toBe(1);
});

it('never lets reserved exceed on hand during reservation operations', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $items = SaleItem::factory()->count(3)->create(['product_variant_id' => $variant->id]);
    $service = stockService();

    $service->increase($variant, $warehouse, 5, StockMovementType::OpeningBalance);

    $first = $service->reserve($items[0], $warehouse, 3);
    $service->reserve($items[1], $warehouse, 2);

    expect(fn () => $service->reserve($items[2], $warehouse, 1))
        ->toThrow(InsufficientStockException::class);

    $level = stockLevelOf($variant, $warehouse);

    expect($level->reserved)->toBe(5)
        ->and($level->reserved)->toBeLessThanOrEqual($level->on_hand);

    $service->fulfillReservation($first);

    $level->refresh();

    expect($level->on_hand)->toBe(2)
        ->and($level->reserved)->toBe(2)
        ->and($level->reserved)->toBeLessThanOrEqual($level->on_hand);

    $service->release(StockReservation::query()->where('sale_item_id', $items[1]->id)->sole());

    $level->refresh();

    expect($level->on_hand)->toBe(2)
        ->and($level->reserved)->toBe(0);
});

it('keeps balance_after equal to the running ledger sum for every movement', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $item = SaleItem::factory()->create(['product_variant_id' => $variant->id]);
    $service = stockService();

    $service->increase($variant, $warehouse, 20, StockMovementType::OpeningBalance);
    $service->decrease($variant, $warehouse, 3, StockMovementType::Sale);
    $service->increase($variant, $warehouse, 7, StockMovementType::PurchaseReceipt);
    $service->markDamaged($variant, $warehouse, 2);
    $service->adjustTo($variant, $warehouse, 15, null, 'Counted');
    $service->fulfillReservation($service->reserve($item, $warehouse, 4));

    $running = 0;
    $movements = StockMovement::query()
        ->where('product_variant_id', $variant->id)
        ->where('warehouse_id', $warehouse->id)
        ->orderBy('id')
        ->get();

    foreach ($movements as $movement) {
        $running += $movement->quantity;

        expect($movement->balance_after)->toBe($running);
    }

    expect($movements)->toHaveCount(6)
        ->and($running)->toBe(11)
        ->and(stockLevelOf($variant, $warehouse)->on_hand)->toBe(11);
});

it('keeps the ledger sum equal to on hand after a random sequence of operations', function () {
    [$variant, $warehouse] = stockVariantWarehouse();
    $item = SaleItem::factory()->create(['product_variant_id' => $variant->id]);
    $service = stockService();

    mt_srand(20261107);
    $service->increase($variant, $warehouse, 500, StockMovementType::OpeningBalance);

    for ($step = 0; $step < 40; $step++) {
        $operation = mt_rand(0, 3);
        $available = $service->available($variant, $warehouse);

        match ($operation) {
            0 => $service->increase($variant, $warehouse, mt_rand(1, 25), StockMovementType::PurchaseReceipt),
            1 => $available > 0
                ? $service->decrease($variant, $warehouse, mt_rand(1, min(25, $available)), StockMovementType::Sale)
                : null,
            2 => $available > 0
                ? $service->markDamaged($variant, $warehouse, mt_rand(1, min(10, $available)))
                : null,
            3 => $service->adjustTo(
                $variant, $warehouse, max($service->available($variant, $warehouse), mt_rand(0, 550)), null, 'Random count',
            ),
        };
    }

    $level = stockLevelOf($variant, $warehouse);
    $ledger = (int) DB::table('stock_movements')
        ->where('product_variant_id', $variant->id)
        ->where('warehouse_id', $warehouse->id)
        ->sum('quantity');

    expect($ledger)->toBe($level->on_hand)
        ->and($level->reserved)->toBe(0);
});
