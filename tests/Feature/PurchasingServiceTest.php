<?php

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\StockMovementType;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Purchasing\PurchasingService;
use App\Services\Purchasing\ReceivingService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function purchasingService(): PurchasingService
{
    return app(PurchasingService::class);
}

function receivingService(): ReceivingService
{
    return app(ReceivingService::class);
}

/**
 * @param  array<int, array<string, mixed>>  $lines
 */
function approvedPurchaseOrder(
    Supplier $supplier, Warehouse $warehouse, User $by, array $lines,
): PurchaseOrder {
    $order = purchasingService()->createOrder($supplier, $warehouse, $lines, $by);

    $order->update([
        'status' => PurchaseOrderStatus::Approved,
        'approved_by' => $by->id,
        'approved_at' => now(),
    ]);

    return $order->refresh();
}

function purchaseLine(ProductVariant $variant, int $quantity, float $unitCost): array
{
    return [
        'variant' => $variant,
        'quantity' => $quantity,
        'unit_cost' => $unitCost,
        'tax_rate' => 0,
    ];
}

function orderItemOf(PurchaseOrder $order, ProductVariant $variant): PurchaseOrderItem
{
    return PurchaseOrderItem::query()
        ->where('purchase_order_id', $order->id)
        ->where('product_variant_id', $variant->id)
        ->sole();
}

function purchaseStockLevel(ProductVariant $variant, Warehouse $warehouse): StockLevel
{
    return StockLevel::query()
        ->where('product_variant_id', $variant->id)
        ->where('warehouse_id', $warehouse->id)
        ->sole();
}

it('receives a purchase order in full and posts cost and stock', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 10, 200.0)]);

    $receipt = receivingService()->createFromOrder($order, $user);

    expect($receipt->status)->toBe(GoodsReceiptStatus::Inspecting)
        ->and($receipt->items)->toHaveCount(1)
        ->and($receipt->items->first()->quantity_received)->toBe(10);

    $posted = receivingService()->post($receipt, $user);

    expect($posted->status)->toBe(GoodsReceiptStatus::Posted)
        ->and($posted->posted_by)->toBe($user->id)
        ->and($posted->posted_at)->not->toBeNull();

    $level = purchaseStockLevel($variant, $warehouse);
    $movement = StockMovement::query()
        ->where('type', StockMovementType::PurchaseReceipt->value)
        ->sole();

    expect($level->on_hand)->toBe(10)
        ->and($level->damaged)->toBe(0)
        ->and($movement->quantity)->toBe(10)
        ->and($movement->balance_after)->toBe(10)
        ->and($variant->refresh()->average_cost)->toBe('200.0000');

    $item = orderItemOf($order, $variant);

    expect($item->quantity_received)->toBe(10)
        ->and($item->quantity_accepted)->toBe(10)
        ->and($order->refresh()->status)->toBe(PurchaseOrderStatus::Received);
});

it('receives a purchase order partially across two receipts', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 10, 100.0)]);

    $first = receivingService()->createFromOrder($order, $user);
    $firstItem = $first->items->first();

    receivingService()->recordLine(
        $first, $variant, 4, 4, 0, 100.0, orderItemOf($order, $variant),
    );
    receivingService()->post($first, $user);

    expect(purchaseStockLevel($variant, $warehouse)->on_hand)->toBe(4)
        ->and($order->refresh()->status)->toBe(PurchaseOrderStatus::PartiallyReceived)
        ->and(orderItemOf($order, $variant)->quantity_received)->toBe(4);

    $second = receivingService()->createFromOrder($order->refresh(), $user);

    expect($second->items)->toHaveCount(1)
        ->and($second->items->first()->quantity_received)->toBe(6)
        ->and($second->items->first()->quantity_short)->toBe(0);

    receivingService()->post($second, $user);

    expect(purchaseStockLevel($variant, $warehouse)->on_hand)->toBe(10)
        ->and(orderItemOf($order, $variant)->quantity_received)->toBe(10)
        ->and($order->refresh()->status)->toBe(PurchaseOrderStatus::Received)
        ->and($variant->refresh()->average_cost)->toBe('100.0000');

    expect($firstItem->refresh()->quantity_short)->toBe(6);
});

it('records damaged units separately from sellable stock', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 10, 200.0)]);
    $receipt = receivingService()->createFromOrder($order, $user);

    receivingService()->recordLine(
        $receipt, $variant, 10, 7, 3, 200.0, orderItemOf($order, $variant),
    );
    receivingService()->post($receipt, $user);

    $level = purchaseStockLevel($variant, $warehouse);

    expect($level->on_hand)->toBe(7)
        ->and($level->damaged)->toBe(3)
        ->and($variant->refresh()->average_cost)->toBe('200.0000');

    $item = orderItemOf($order, $variant);

    expect($item->quantity_received)->toBe(10)
        ->and($item->quantity_accepted)->toBe(7)
        ->and($order->refresh()->status)->toBe(PurchaseOrderStatus::Received);

    $damage = StockMovement::query()
        ->where('type', StockMovementType::Damage->value)
        ->sole();

    expect($damage->quantity)->toBe(-3)
        ->and($damage->balance_after)->toBe(7);
});

it('records a shortage and closes the purchase order with a documented outcome', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 10, 100.0)]);
    $receipt = receivingService()->createFromOrder($order, $user);

    receivingService()->recordLine(
        $receipt, $variant, 8, 8, 0, 100.0, orderItemOf($order, $variant),
    );
    receivingService()->post($receipt, $user);

    expect($receipt->refresh()->items->first()->quantity_short)->toBe(2)
        ->and($order->refresh()->status)->toBe(PurchaseOrderStatus::PartiallyReceived);

    $closed = purchasingService()->close($order, $user, 'Supplier could not deliver the rest');

    expect($closed->status)->toBe(PurchaseOrderStatus::Closed)
        ->and($closed->notes)->toContain('Supplier could not deliver the rest');
});

it('refuses to close a purchase order while a remaining quantity has no outcome', function () {
    $user = User::factory()->create();
    $variant = ProductVariant::factory()->create();
    $order = PurchaseOrder::factory()->partiallyReceived()->create();
    $orderItem = PurchaseOrderItem::factory()->create([
        'purchase_order_id' => $order->id,
        'product_variant_id' => $variant->id,
        'quantity_ordered' => 10,
        'quantity_received' => 8,
        'quantity_accepted' => 8,
        'unit_cost' => 100,
        'discount' => 0,
        'tax_rate' => 0,
        'line_total' => 800,
    ]);

    $receipt = GoodsReceipt::factory()->posted()->create([
        'purchase_order_id' => $order->id,
        'supplier_id' => $order->supplier_id,
        'warehouse_id' => $order->warehouse_id,
    ]);

    $receiptItem = GoodsReceiptItem::factory()->create([
        'goods_receipt_id' => $receipt->id,
        'purchase_order_item_id' => $orderItem->id,
        'product_variant_id' => $variant->id,
        'quantity_received' => 8,
        'quantity_accepted' => 8,
        'quantity_damaged' => 0,
        'quantity_short' => 0,
        'unit_cost' => 100,
    ]);

    expect(fn () => purchasingService()->close($order, $user))
        ->toThrow(InvalidArgumentException::class);

    $receiptItem->update(['quantity_short' => 2]);

    expect(purchasingService()->close($order->refresh(), $user)->status)
        ->toBe(PurchaseOrderStatus::Closed);
});

it('rejects an over-receipt on an order line', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0]);

    $order = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 10, 100.0)]);
    $receipt = receivingService()->createFromOrder($order, $user);

    expect(fn () => receivingService()->recordLine(
        $receipt, $variant, 11, 11, 0, 100.0, orderItemOf($order, $variant),
    ))->toThrow(InvalidArgumentException::class);

    expect(StockMovement::query()->count())->toBe(0)
        ->and($receipt->refresh()->items->first()->quantity_received)->toBe(10);
});

it('keeps posted receipts immutable', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0]);

    $order = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 5, 100.0)]);
    $receipt = receivingService()->createFromOrder($order, $user);
    $posted = receivingService()->post($receipt, $user);

    expect(fn () => receivingService()->post($posted, $user))
        ->toThrow(InvalidArgumentException::class, 'A posted receipt is immutable.');

    expect(fn () => receivingService()->cancel($posted, $user))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => receivingService()->recordLine(
        $posted, $variant, 1, 1, 0, 100.0, orderItemOf($order, $variant),
    ))->toThrow(InvalidArgumentException::class, 'A posted or cancelled receipt cannot be edited.');

    expect($posted->refresh()->status)->toBe(GoodsReceiptStatus::Posted);
});

it('recomputes the weighted average across two receipts', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $firstOrder = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 10, 200.0)]);
    receivingService()->post(receivingService()->createFromOrder($firstOrder, $user), $user);

    $secondOrder = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 10, 240.0)]);
    receivingService()->post(receivingService()->createFromOrder($secondOrder, $user), $user);

    expect(purchaseStockLevel($variant, $warehouse)->on_hand)->toBe(20)
        ->and($variant->refresh()->average_cost)->toBe('220.0000')
        ->and($variant->last_purchase_cost)->toBe('240.0000');
});

it('creates purchase orders grouped by suggested supplier from an approved request', function () {
    $requester = User::factory()->create();
    $approver = User::factory()->create();
    $approver->givePermissionTo('approve-purchase-request');

    $warehouse = Warehouse::factory()->create();
    $supplierA = Supplier::factory()->create();
    $supplierB = Supplier::factory()->create();
    $variantA = ProductVariant::factory()->create();
    $variantB = ProductVariant::factory()->create();

    $request = purchasingService()->createRequest($warehouse, [
        ['variant' => $variantA, 'quantity' => 5, 'suggested_supplier' => $supplierA],
        ['variant' => $variantB, 'quantity' => 8, 'suggested_supplier' => $supplierB],
        ['variant' => ProductVariant::factory()->create(), 'quantity' => 2, 'suggested_supplier' => $supplierA],
    ], $requester, 'Restock jeans');

    expect($request->status)->toBe(PurchaseRequestStatus::Draft)
        ->and($request->items)->toHaveCount(3);

    expect(fn () => purchasingService()->approveRequest($request, $approver))
        ->toThrow(InvalidStatusTransitionException::class);

    purchasingService()->submitRequest($request);
    purchasingService()->approveRequest($request, $approver);

    $orders = purchasingService()->createOrdersFromRequest($request->refresh(), $approver);

    expect($orders)->toHaveCount(2)
        ->and($request->refresh()->status)->toBe(PurchaseRequestStatus::Converted);

    $ordersBySupplier = $orders->keyBy('supplier_id');

    expect($ordersBySupplier->get($supplierA->id)->items)->toHaveCount(2)
        ->and($ordersBySupplier->get($supplierB->id)->items)->toHaveCount(1)
        ->and($orders->every(fn (PurchaseOrder $order): bool => $order->purchase_request_id === $request->id))
        ->toBeTrue();
});

it('auto-approves orders within the creator limit and requires a manager above it', function () {
    $purchaser = User::factory()->create();
    $purchaser->assignRole('purchaser');

    $manager = User::factory()->create();
    $manager->assignRole('purchasing-manager');
    $manager->givePermissionTo('approve-purchase-order');

    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create();

    $small = purchasingService()->createOrder(
        $supplier, $warehouse, [purchaseLine($variant, 5, 1000.0)], $purchaser,
    );

    $autoApproved = purchasingService()->submitForApproval($small);

    expect($autoApproved->status)->toBe(PurchaseOrderStatus::Approved)
        ->and($autoApproved->approved_by)->toBe($purchaser->id);

    $large = purchasingService()->createOrder(
        $supplier, $warehouse, [purchaseLine($variant, 20, 1000.0)], $purchaser,
    );

    $pending = purchasingService()->submitForApproval($large);

    expect($pending->status)->toBe(PurchaseOrderStatus::PendingApproval)
        ->and($pending->approved_by)->toBeNull();

    $purchaser->givePermissionTo('approve-purchase-order');

    expect(fn () => purchasingService()->approveOrder($pending, $purchaser))
        ->toThrow(AuthorizationException::class);

    expect(purchasingService()->approveOrder($pending, $manager)->status)
        ->toBe(PurchaseOrderStatus::Approved);
});

it('requires the quick purchase permission and posts order and receipt in one step', function () {
    $blocked = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    expect(fn () => purchasingService()->quickPurchase($supplier, $warehouse, [
        ['variant' => $variant, 'received' => 5, 'accepted' => 5, 'unit_cost' => 200.0, 'tax_rate' => 0],
    ], $blocked))->toThrow(AuthorizationException::class);

    $owner = User::factory()->create();
    $owner->assignRole('owner');

    $receipt = purchasingService()->quickPurchase($supplier, $warehouse, [
        ['variant' => $variant, 'received' => 5, 'accepted' => 4, 'damaged' => 1, 'unit_cost' => 200.0, 'tax_rate' => 0],
    ], $owner);

    expect($receipt->status)->toBe(GoodsReceiptStatus::Posted)
        ->and($receipt->items->first()->quantity_accepted)->toBe(4)
        ->and($receipt->items->first()->quantity_damaged)->toBe(1);

    $level = purchaseStockLevel($variant, $warehouse);

    expect($level->on_hand)->toBe(4)
        ->and($level->damaged)->toBe(1)
        ->and($variant->refresh()->average_cost)->toBe('200.0000');

    $order = PurchaseOrder::query()->with('receipts')->sole();

    expect($order->status)->toBe(PurchaseOrderStatus::Closed)
        ->and($order->receipts)->toHaveCount(1);
});

it('cancels a purchase order only before stock is received', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0]);

    $order = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 5, 100.0)]);

    expect(fn () => purchasingService()->cancel($order, $user, '   '))
        ->toThrow(InvalidArgumentException::class);

    $cancelled = purchasingService()->cancel($order, $user, 'Duplicate order');

    expect($cancelled->status)->toBe(PurchaseOrderStatus::Cancelled)
        ->and($cancelled->notes)->toContain('Duplicate order');

    $receivingOrder = approvedPurchaseOrder($supplier, $warehouse, $user, [purchaseLine($variant, 5, 100.0)]);
    receivingService()->post(receivingService()->createFromOrder($receivingOrder, $user), $user);

    expect(fn () => purchasingService()->cancel($receivingOrder->refresh(), $user, 'Too late'))
        ->toThrow(InvalidArgumentException::class);
});
