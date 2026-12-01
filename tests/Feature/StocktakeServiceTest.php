<?php

use App\Enums\StockMovementType;
use App\Enums\StocktakeStatus;
use App\Enums\StocktakeType;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use App\Services\Inventory\StocktakeService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function stocktakeService(): StocktakeService
{
    return app(StocktakeService::class);
}

function stocktakeLevel(ProductVariant $variant, Warehouse $warehouse): StockLevel
{
    return StockLevel::query()
        ->where('product_variant_id', $variant->id)
        ->where('warehouse_id', $warehouse->id)
        ->sole();
}

function stocktakeItemOf(Stocktake $stocktake, ProductVariant $variant): StocktakeItem
{
    return $stocktake->items()->where('product_variant_id', $variant->id)->sole();
}

function stocktakeOwner(): User
{
    $user = User::factory()->create();
    $user->assignRole('owner');

    return $user;
}

function stocktakeWithCount(
    Warehouse $warehouse, ProductVariant $variant, int $onHand, int $counted, User $by,
): Stocktake {
    app(StockService::class)->increase($variant, $warehouse, $onHand, StockMovementType::OpeningBalance);

    $stocktake = stocktakeService()->create($warehouse, StocktakeType::Full, $by);
    $stocktake = stocktakeService()->start($stocktake);
    stocktakeService()->recordCount($stocktake, $variant, $counted, $by);

    return stocktakeService()->submitForReview($stocktake);
}

it('counts, reviews and approves a variance with a reason', function () {
    $user = stocktakeOwner();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 100]);

    app(StockService::class)->increase($variant, $warehouse, 10, StockMovementType::OpeningBalance);

    $stocktake = stocktakeService()->create($warehouse, StocktakeType::Full, $user);

    expect($stocktake->status)->toBe(StocktakeStatus::Draft)
        ->and($stocktake->number)->toStartWith('STK-')
        ->and($stocktake->items)->toHaveCount(0);

    $stocktake = stocktakeService()->start($stocktake);

    expect($stocktake->status)->toBe(StocktakeStatus::Counting)
        ->and($stocktake->started_at)->not->toBeNull()
        ->and(stocktakeItemOf($stocktake, $variant)->system_quantity)->toBe(10);

    stocktakeService()->recordCount($stocktake, $variant, 8, $user);

    $stocktake = stocktakeService()->submitForReview($stocktake);
    $item = stocktakeItemOf($stocktake, $variant);

    expect($stocktake->status)->toBe(StocktakeStatus::Review)
        ->and($item->counted_quantity)->toBe(8)
        ->and($item->variance)->toBe(-2)
        ->and($item->variance_value)->toBe('-200.00');

    expect(fn () => stocktakeService()->approve($stocktake, $user))
        ->toThrow(InvalidArgumentException::class);

    expect($stocktake->refresh()->status)->toBe(StocktakeStatus::Review);

    stocktakeService()->recordReason($stocktake, $variant, 'Two pairs missing');

    $stocktake = stocktakeService()->approve($stocktake, $user);
    $item = stocktakeItemOf($stocktake, $variant);
    $movement = StockMovement::query()
        ->where('type', StockMovementType::StocktakeAdjustment)
        ->sole();

    expect($stocktake->status)->toBe(StocktakeStatus::Approved)
        ->and($stocktake->approved_by)->toBe($user->id)
        ->and($stocktake->approved_at)->not->toBeNull()
        ->and($item->reason)->toBe('Two pairs missing')
        ->and(stocktakeLevel($variant, $warehouse)->on_hand)->toBe(8)
        ->and(stocktakeLevel($variant, $warehouse)->last_counted_at)->not->toBeNull()
        ->and($movement->quantity)->toBe(-2)
        ->and($movement->balance_after)->toBe(8)
        ->and($movement->note)->toBe('Two pairs missing')
        ->and($variant->refresh()->average_cost)->toBe('100.0000');
});

it('limits a partial stocktake to the selected category', function () {
    $user = stocktakeOwner();
    $warehouse = Warehouse::factory()->create();
    $category = Category::factory()->create();
    $scopedProduct = Product::factory()->create(['category_id' => $category->id]);
    $scopedVariant = ProductVariant::factory()->create(['product_id' => $scopedProduct->id]);
    $otherVariant = ProductVariant::factory()->create();

    app(StockService::class)->increase($scopedVariant, $warehouse, 4, StockMovementType::OpeningBalance);
    app(StockService::class)->increase($otherVariant, $warehouse, 9, StockMovementType::OpeningBalance);

    $stocktake = stocktakeService()->create($warehouse, StocktakeType::Partial, $user, $category);
    $stocktake = stocktakeService()->start($stocktake);

    expect($stocktake->category_id)->toBe($category->id)
        ->and($stocktake->items)->toHaveCount(1)
        ->and(stocktakeItemOf($stocktake, $scopedVariant)->system_quantity)->toBe(4)
        ->and($stocktake->items->pluck('product_variant_id')->all())->toBe([$scopedVariant->id]);
});

it('keeps a zero variance item unchanged when stock moved after the snapshot', function () {
    $user = stocktakeOwner();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 100]);

    $stocktake = stocktakeWithCount($warehouse, $variant, 10, 10, $user);

    app(StockService::class)->decrease($variant, $warehouse, 2, StockMovementType::Sale);

    $stocktake = stocktakeService()->approve($stocktake, $user);

    expect($stocktake->status)->toBe(StocktakeStatus::Approved)
        ->and(stocktakeLevel($variant, $warehouse)->on_hand)->toBe(8)
        ->and(StockMovement::query()->where('type', StockMovementType::StocktakeAdjustment)->count())->toBe(0)
        ->and(StockMovement::query()->where('type', StockMovementType::Sale)->sole()->quantity)->toBe(-2);
});

it('posts only the difference against live on hand for a real variance', function () {
    $user = stocktakeOwner();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 100]);

    $stocktake = stocktakeWithCount($warehouse, $variant, 10, 9, $user);
    stocktakeService()->recordReason($stocktake, $variant, 'One unit missing');

    app(StockService::class)->decrease($variant, $warehouse, 2, StockMovementType::Sale);

    $stocktake = stocktakeService()->approve($stocktake, $user);
    $movement = StockMovement::query()
        ->where('type', StockMovementType::StocktakeAdjustment)
        ->sole();

    expect(stocktakeLevel($variant, $warehouse)->on_hand)->toBe(9)
        ->and($movement->quantity)->toBe(1)
        ->and($movement->balance_after)->toBe(9);
});

it('shows the live on hand comparison when a variance plus a movement happen', function () {
    $user = stocktakeOwner();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 100]);

    $stocktake = stocktakeWithCount($warehouse, $variant, 10, 7, $user);
    stocktakeService()->recordReason($stocktake, $variant, 'Three units missing');

    app(StockService::class)->decrease($variant, $warehouse, 2, StockMovementType::Sale);

    $stocktake = stocktakeService()->approve($stocktake, $user);
    $movement = StockMovement::query()
        ->where('type', StockMovementType::StocktakeAdjustment)
        ->sole();

    expect(stocktakeLevel($variant, $warehouse)->on_hand)->toBe(7)
        ->and($movement->quantity)->toBe(-1)
        ->and($movement->balance_after)->toBe(7);
});

it('requires the stocktake approval permission', function () {
    $blocked = User::factory()->create();
    $owner = stocktakeOwner();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 100]);

    $stocktake = stocktakeWithCount($warehouse, $variant, 10, 10, $owner);

    expect(fn () => stocktakeService()->approve($stocktake, $blocked))
        ->toThrow(AuthorizationException::class);

    expect(stocktakeService()->approve($stocktake, $owner)->status)->toBe(StocktakeStatus::Approved);
});

it('needs a manager when the variance value is above the approver limit', function () {
    $keeper = User::factory()->create();
    $keeper->assignRole('warehouse-keeper');
    $keeper->givePermissionTo('approve-stocktake-variance');

    $manager = User::factory()->create();
    $manager->assignRole('branch-manager');
    $manager->givePermissionTo('approve-stocktake-variance');

    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 200]);

    $stocktake = stocktakeWithCount($warehouse, $variant, 10, 0, $keeper);
    stocktakeService()->recordReason($stocktake, $variant, 'Damaged during storage');

    expect(fn () => stocktakeService()->approve($stocktake, $keeper))
        ->toThrow(AuthorizationException::class);

    expect($stocktake->refresh()->status)->toBe(StocktakeStatus::Review);

    $stocktake = stocktakeService()->approve($stocktake, $manager);

    expect($stocktake->status)->toBe(StocktakeStatus::Approved)
        ->and(stocktakeLevel($variant, $warehouse)->on_hand)->toBe(0);
});

it('requires every line to be counted before review', function () {
    $user = stocktakeOwner();
    $warehouse = Warehouse::factory()->create();
    $first = ProductVariant::factory()->create();
    $second = ProductVariant::factory()->create();

    app(StockService::class)->increase($first, $warehouse, 3, StockMovementType::OpeningBalance);

    $stocktake = stocktakeService()->create($warehouse, StocktakeType::Full, $user);
    $stocktake = stocktakeService()->start($stocktake);

    stocktakeService()->recordCount($stocktake, $first, 3, $user);

    expect(fn () => stocktakeService()->submitForReview($stocktake))
        ->toThrow(InvalidArgumentException::class);
});

it('cancels a stocktake before approval and refuses after it', function () {
    $user = stocktakeOwner();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 100]);

    app(StockService::class)->increase($variant, $warehouse, 5, StockMovementType::OpeningBalance);

    $stocktake = stocktakeService()->create($warehouse, StocktakeType::Full, $user);
    $stocktake = stocktakeService()->start($stocktake);

    $cancelled = stocktakeService()->cancel($stocktake, $user);

    expect($cancelled->status)->toBe(StocktakeStatus::Cancelled)
        ->and(stocktakeLevel($variant, $warehouse)->on_hand)->toBe(5);

    $second = stocktakeService()->create($warehouse, StocktakeType::Full, $user);
    $second = stocktakeService()->start($second);
    stocktakeService()->recordCount($second, $variant, 5, $user);
    $second = stocktakeService()->approve(stocktakeService()->submitForReview($second), $user);

    expect(fn () => stocktakeService()->cancel($second, $user))
        ->toThrow(InvalidStatusTransitionException::class);
});
