<?php

use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Enums\SupplierReturnStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\CostAdjustment;
use App\Models\GoodsReceipt;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Purchasing\PurchasingService;
use App\Services\Purchasing\ReceivingService;
use App\Services\Purchasing\SupplierBillingService;
use App\Services\Purchasing\SupplierReturnService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function supplierReturnsService(): SupplierReturnService
{
    return app(SupplierReturnService::class);
}

function supplierReturnsBilling(): SupplierBillingService
{
    return app(SupplierBillingService::class);
}

function supplierReturnsPurchasing(): PurchasingService
{
    return app(PurchasingService::class);
}

function supplierReturnsReceiving(): ReceivingService
{
    return app(ReceivingService::class);
}

function supplierReturnsApprovedOrder(
    Supplier $supplier, Warehouse $warehouse, User $by, ProductVariant $variant, int $quantity, float $unitCost,
): PurchaseOrder {
    $order = supplierReturnsPurchasing()->createOrder($supplier, $warehouse, [[
        'variant' => $variant,
        'quantity' => $quantity,
        'unit_cost' => $unitCost,
        'tax_rate' => 0,
    ]], $by);

    $order->update([
        'status' => PurchaseOrderStatus::Approved,
        'approved_by' => $by->id,
        'approved_at' => now(),
    ]);

    return $order->refresh();
}

function supplierReturnsReceiveInFull(PurchaseOrder $order, User $by): GoodsReceipt
{
    return supplierReturnsReceiving()->post(
        supplierReturnsReceiving()->createFromOrder($order, $by),
        $by,
    );
}

function supplierReturnsStock(ProductVariant $variant, Warehouse $warehouse): StockLevel
{
    return StockLevel::query()
        ->where('product_variant_id', $variant->id)
        ->where('warehouse_id', $warehouse->id)
        ->sole();
}

it('values a supplier return at the current average cost without changing the average', function () {
    $approver = User::factory()->create();
    $approver->givePermissionTo('approve-supplier-return');

    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    supplierReturnsReceiveInFull(
        supplierReturnsApprovedOrder($supplier, $warehouse, $approver, $variant, 10, 100.0),
        $approver,
    );

    supplierReturnsReceiveInFull(
        supplierReturnsApprovedOrder($supplier, $warehouse, $approver, $variant, 10, 200.0),
        $approver,
    );

    expect($variant->refresh()->average_cost)->toBe('150.0000')
        ->and(supplierReturnsStock($variant, $warehouse)->on_hand)->toBe(20);

    SupplierInvoice::factory()->approved()->create([
        'supplier_id' => $supplier->id,
        'total' => 1000,
        'paid_total' => 0,
    ]);

    supplierReturnsBilling()->refreshSupplierBalance($supplier);

    $return = supplierReturnsService()->create($supplier, $warehouse, [[
        'variant' => $variant,
        'quantity' => 5,
        'reason' => 'Overstock',
    ]], $approver, null, 'Overstock');

    expect($return->status)->toBe(SupplierReturnStatus::Draft)
        ->and($return->number)->toStartWith('SR-')
        ->and($return->total_value)->toBe('750.00');

    $approved = supplierReturnsService()->approve($return, $approver);

    expect($approved->status)->toBe(SupplierReturnStatus::Approved)
        ->and($approved->approved_by)->toBe($approver->id);

    $shipped = supplierReturnsService()->ship($approved, $approver);

    expect($shipped->status)->toBe(SupplierReturnStatus::Shipped)
        ->and($shipped->total_value)->toBe('750.00')
        ->and($shipped->items->first()->unit_cost)->toBe('150.0000')
        ->and(supplierReturnsStock($variant, $warehouse)->on_hand)->toBe(15)
        ->and($variant->refresh()->average_cost)->toBe('150.0000');

    $movement = StockMovement::query()
        ->where('type', StockMovementType::SupplierReturn->value)
        ->sole();

    expect($movement->quantity)->toBe(-5)
        ->and($movement->unit_cost)->toBe('150.0000')
        ->and($movement->balance_after)->toBe(15);

    $settled = supplierReturnsService()->settle($shipped, 'CN-001', 700.0, $approver);

    expect($settled->status)->toBe(SupplierReturnStatus::Settled)
        ->and($settled->credit_note_number)->toBe('CN-001')
        ->and($settled->credit_amount)->toBe('700.00')
        ->and($supplier->refresh()->balance)->toBe('300.00');

    $adjustment = CostAdjustment::query()->sole();

    expect($adjustment->quantity_affected)->toBe(5)
        ->and($adjustment->adjustment_amount)->toBe('-50.00')
        ->and($adjustment->reason)->toContain('settlement variance');
});

it('requires the supplier return approval permission', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create();

    $return = supplierReturnsService()->create($supplier, $warehouse, [[
        'variant' => $variant,
        'quantity' => 2,
    ]], $user);

    expect(fn () => supplierReturnsService()->approve($return, $user))
        ->toThrow(AuthorizationException::class);

    expect($return->refresh()->status)->toBe(SupplierReturnStatus::Draft);
});

it('refuses to ship more stock than is available and can still cancel an approved return', function () {
    $approver = User::factory()->create();
    $approver->givePermissionTo('approve-supplier-return');

    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 50, 'last_purchase_cost' => 50]);

    $return = supplierReturnsService()->create($supplier, $warehouse, [[
        'variant' => $variant,
        'quantity' => 5,
    ]], $approver);

    $approved = supplierReturnsService()->approve($return, $approver);

    expect(fn () => supplierReturnsService()->ship($approved, $approver))
        ->toThrow(InsufficientStockException::class);

    expect($approved->refresh()->status)->toBe(SupplierReturnStatus::Approved);

    $cancelled = supplierReturnsService()->cancel($approved, $approver);

    expect($cancelled->status)->toBe(SupplierReturnStatus::Cancelled)
        ->and(StockMovement::query()->count())->toBe(0);
});
