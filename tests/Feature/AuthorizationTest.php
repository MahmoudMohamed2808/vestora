<?php

use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\DailyClosing;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\Register;
use App\Models\Sale;
use App\Models\StockLevel;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\TransferService;
use App\Services\Purchasing\PurchasingService;
use App\Services\Sales\SalesService;
use App\Services\Sales\ShiftService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function authorizationUser(string $role, ?Branch $branch = null): User
{
    $user = User::factory()->create(['branch_id' => $branch?->getKey()]);
    $user->assignRole($role);

    return $user;
}

function authorizationBranch(): Branch
{
    return Branch::factory()->create();
}

function authorizationWarehouse(Branch $branch): Warehouse
{
    return Warehouse::factory()->create(['branch_id' => $branch->id]);
}

function authorizationPurchaseOrder(Branch $branch): PurchaseOrder
{
    return PurchaseOrder::factory()->create([
        'warehouse_id' => authorizationWarehouse($branch)->id,
    ]);
}

function authorizationTransfer(Branch $branch): StockTransfer
{
    return StockTransfer::factory()->create([
        'from_warehouse_id' => authorizationWarehouse($branch)->id,
        'to_warehouse_id' => authorizationWarehouse($branch)->id,
    ]);
}

function authorizationStockLevel(Branch $branch): StockLevel
{
    return StockLevel::factory()->create([
        'warehouse_id' => authorizationWarehouse($branch)->id,
    ]);
}

function authorizationSale(Branch $branch): Sale
{
    return Sale::factory()->create([
        'branch_id' => $branch->id,
        'warehouse_id' => authorizationWarehouse($branch)->id,
    ]);
}

function authorizationShift(Branch $branch): CashierShift
{
    $register = Register::factory()->create([
        'branch_id' => $branch->id,
        'warehouse_id' => authorizationWarehouse($branch)->id,
    ]);

    return CashierShift::factory()->create(['register_id' => $register->id]);
}

function authorizationClosing(Branch $branch): DailyClosing
{
    return DailyClosing::factory()->create(['branch_id' => $branch->id]);
}

dataset('sensitive action matrix', [
    'super-admin' => ['super-admin', true, true, true, true, true, true, true, true],
    'owner' => ['owner', true, true, true, true, true, true, true, true],
    'admin' => ['admin', true, true, true, true, true, true, true, true],
    'branch-manager' => ['branch-manager', false, true, true, true, true, true, true, true],
    'cashier' => ['cashier', false, false, false, true, false, false, false, false],
    'warehouse-keeper' => ['warehouse-keeper', false, false, true, false, true, false, false, false],
    'purchaser' => ['purchaser', true, false, false, false, true, false, false, false],
    'purchasing-manager' => ['purchasing-manager', true, false, false, false, true, true, false, false],
    'accountant' => ['accountant', false, false, false, false, true, true, false, false],
    'online-orders-agent' => ['online-orders-agent', false, false, false, true, false, false, false, false],
]);

it('enforces the sensitive action matrix per role', function (
    string $role,
    bool $approvePurchaseOrder,
    bool $approveTransfer,
    bool $manualStockAdjustment,
    bool $cancelSale,
    bool $viewCost,
    bool $viewMargin,
    bool $forceCloseShift,
    bool $reopenDay,
) {
    $branch = authorizationBranch();
    $user = authorizationUser($role, $branch);

    $order = authorizationPurchaseOrder($branch);
    $transfer = authorizationTransfer($branch);
    $stockLevel = authorizationStockLevel($branch);
    $sale = authorizationSale($branch);
    $variant = ProductVariant::factory()->create();
    $shift = authorizationShift($branch);
    $closing = authorizationClosing($branch);

    expect(Gate::forUser($user)->allows('approve', $order))->toBe($approvePurchaseOrder)
        ->and(Gate::forUser($user)->allows('approve', $transfer))->toBe($approveTransfer)
        ->and(Gate::forUser($user)->allows('adjust', $stockLevel))->toBe($manualStockAdjustment)
        ->and(Gate::forUser($user)->allows('cancel', $sale))->toBe($cancelSale)
        ->and(Gate::forUser($user)->allows('viewCost', $variant))->toBe($viewCost)
        ->and(Gate::forUser($user)->allows('viewMargin', $sale))->toBe($viewMargin)
        ->and(Gate::forUser($user)->allows('forceClose', $shift))->toBe($forceCloseShift)
        ->and(Gate::forUser($user)->allows('reopen', $closing))->toBe($reopenDay);
})->with('sensitive action matrix');

it('scopes branch-owned records for non company-wide users', function () {
    $branchA = authorizationBranch();
    $branchB = authorizationBranch();
    $manager = authorizationUser('branch-manager', $branchA);

    $saleA = authorizationSale($branchA);
    $saleB = authorizationSale($branchB);
    $central = Sale::factory()->create([
        'branch_id' => null,
        'warehouse_id' => authorizationWarehouse($branchA)->id,
    ]);

    $visibleSales = Sale::query()->forUser($manager)->pluck('id')->all();

    expect($visibleSales)->toContain($saleA->id, $central->id)
        ->and($visibleSales)->not->toContain($saleB->id)
        ->and($saleA->isVisibleTo($manager))->toBeTrue()
        ->and($central->isVisibleTo($manager))->toBeTrue()
        ->and($saleB->isVisibleTo($manager))->toBeFalse();
});

it('lets company-wide roles see every branch', function () {
    $branchA = authorizationBranch();
    $branchB = authorizationBranch();
    $owner = authorizationUser('owner', $branchA);

    $saleA = authorizationSale($branchA);
    $saleB = authorizationSale($branchB);

    expect(Sale::query()->forUser($owner)->pluck('id')->all())
        ->toContain($saleA->id, $saleB->id)
        ->and($saleB->isVisibleTo($owner))->toBeTrue();
});

it('derives branch ownership through warehouses, registers and transfers', function () {
    $branchA = authorizationBranch();
    $branchB = authorizationBranch();
    $manager = authorizationUser('branch-manager', $branchA);

    $orderA = authorizationPurchaseOrder($branchA);
    $orderB = authorizationPurchaseOrder($branchB);
    $shiftA = authorizationShift($branchA);
    $shiftB = authorizationShift($branchB);
    $transferA = authorizationTransfer($branchA);
    $transferB = authorizationTransfer($branchB);
    $crossBranchTransfer = StockTransfer::factory()->create([
        'from_warehouse_id' => authorizationWarehouse($branchA)->id,
        'to_warehouse_id' => authorizationWarehouse($branchB)->id,
    ]);

    expect(PurchaseOrder::query()->forUser($manager)->pluck('id')->all())
        ->toContain($orderA->id)
        ->not->toContain($orderB->id)
        ->and(CashierShift::query()->forUser($manager)->pluck('id')->all())
        ->toContain($shiftA->id)
        ->not->toContain($shiftB->id)
        ->and(StockTransfer::query()->forUser($manager)->pluck('id')->all())
        ->toContain($transferA->id, $crossBranchTransfer->id)
        ->not->toContain($transferB->id);
});

it('checks branch access for direct branch records', function () {
    $branchA = authorizationBranch();
    $branchB = authorizationBranch();
    $manager = authorizationUser('branch-manager', $branchA);
    $owner = authorizationUser('owner', $branchA);

    expect($manager->canAccessBranch($branchA->id))->toBeTrue()
        ->and($manager->canAccessBranch($branchB->id))->toBeFalse()
        ->and($manager->canAccessBranch(null))->toBeTrue()
        ->and($owner->canAccessBranch($branchB->id))->toBeTrue();
});

it('denies policy actions on records from another branch', function () {
    $branchA = authorizationBranch();
    $branchB = authorizationBranch();
    $manager = authorizationUser('branch-manager', $branchA);
    $saleB = authorizationSale($branchB);
    $transferB = authorizationTransfer($branchB);

    expect(Gate::forUser($manager)->allows('cancel', $saleB))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('approve', $transferB))->toBeFalse();
});

it('re-checks permissions inside services', function () {
    $branch = authorizationBranch();
    $blocked = authorizationUser('warehouse-keeper', $branch);

    $order = authorizationPurchaseOrder($branch);
    $transfer = authorizationTransfer($branch);
    $sale = authorizationSale($branch);
    $closing = authorizationClosing($branch);

    expect(fn () => app(PurchasingService::class)->approveOrder($order, $blocked))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(TransferService::class)->approve($transfer, $blocked))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(SalesService::class)->cancel($sale, $blocked, 'Customer changed their mind'))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(ShiftService::class)->reopenDay($closing, $blocked, 'Correction'))
        ->toThrow(AuthorizationException::class);
});

it('seeds every role and custom permission', function () {
    expect(\Spatie\Permission\Models\Role::query()->pluck('name')->all())
        ->toContain('super-admin', 'owner', 'admin', 'branch-manager', 'cashier', 'warehouse-keeper', 'purchaser', 'purchasing-manager', 'accountant', 'online-orders-agent', 'online-orders-clerk')
        ->and(\Spatie\Permission\Models\Permission::query()->pluck('name')->all())
        ->toContain('approve-purchase-order', 'approve-transfer', 'manual-stock-adjustment', 'cancel-sale', 'view-cost', 'view-margin', 'force-close-shift', 'reopen-day')
        ->and(\Spatie\Permission\Models\Permission::query()->where('name', 'ViewAny:Sale')->exists())->toBeTrue();
});
