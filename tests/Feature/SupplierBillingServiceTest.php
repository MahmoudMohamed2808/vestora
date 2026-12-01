<?php

use App\Enums\GoodsReceiptStatus;
use App\Enums\MatchStatus;
use App\Enums\PurchaseExpenseType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierReturnStatus;
use App\Exceptions\MatchingVarianceException;
use App\Models\CostAdjustment;
use App\Models\GoodsReceipt;
use App\Models\PaymentMethod;
use App\Models\ProductVariant;
use App\Models\PurchaseExpense;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockLevel;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Purchasing\PurchasingService;
use App\Services\Purchasing\ReceivingService;
use App\Services\Purchasing\SupplierBillingService;
use Database\Seeders\RolesAndPermissionsSeeder;
use InvalidArgumentException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function supplierBillingService(): SupplierBillingService
{
    return app(SupplierBillingService::class);
}

function supplierBillingPurchasing(): PurchasingService
{
    return app(PurchasingService::class);
}

function supplierBillingReceiving(): ReceivingService
{
    return app(ReceivingService::class);
}

function supplierBillingApprovedOrder(
    Supplier $supplier, Warehouse $warehouse, User $by, ProductVariant $variant, int $quantity, float $unitCost,
): PurchaseOrder {
    $order = supplierBillingPurchasing()->createOrder($supplier, $warehouse, [[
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

function supplierBillingOrderItem(PurchaseOrder $order, ProductVariant $variant): PurchaseOrderItem
{
    return PurchaseOrderItem::query()
        ->where('purchase_order_id', $order->id)
        ->where('product_variant_id', $variant->id)
        ->sole();
}

function supplierBillingReceiveInFull(PurchaseOrder $order, User $by): GoodsReceipt
{
    return supplierBillingReceiving()->post(
        supplierBillingReceiving()->createFromOrder($order, $by),
        $by,
    );
}

function supplierBillingReceiptFor(
    PurchaseOrder $order, User $by, ProductVariant $variant, int $received, int $accepted, int $damaged = 0,
): GoodsReceipt {
    $receipt = supplierBillingReceiving()->createFromOrder($order, $by);

    supplierBillingReceiving()->recordLine(
        $receipt,
        $variant,
        $received,
        $accepted,
        $damaged,
        (float) supplierBillingOrderItem($order, $variant)->unit_cost,
        supplierBillingOrderItem($order, $variant),
    );

    return supplierBillingReceiving()->post($receipt, $by);
}

function supplierBillingStock(ProductVariant $variant, Warehouse $warehouse): StockLevel
{
    return StockLevel::query()
        ->where('product_variant_id', $variant->id)
        ->where('warehouse_id', $warehouse->id)
        ->sole();
}

it('runs a purchase order through receipt, invoice, payment and allocation', function () {
    config(['features.supplier_payments' => true]);

    $user = User::factory()->create();
    $supplier = Supplier::factory()->credit()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);
    $method = PaymentMethod::factory()->create();

    $order = supplierBillingApprovedOrder($supplier, $warehouse, $user, $variant, 10, 100.0);
    $receipt = supplierBillingReceiveInFull($order, $user);

    expect($receipt->status)->toBe(GoodsReceiptStatus::Posted)
        ->and($variant->refresh()->average_cost)->toBe('100.0000')
        ->and(supplierBillingStock($variant, $warehouse)->on_hand)->toBe(10);

    $invoice = supplierBillingService()->createFromReceipts(
        $supplier, [$receipt->id], 'SUP-INV-001', $user,
    );

    expect($invoice->status)->toBe(SupplierInvoiceStatus::Draft)
        ->and($invoice->match_status)->toBe(MatchStatus::Pending)
        ->and($invoice->items)->toHaveCount(1)
        ->and($invoice->items->first()->quantity)->toBe(10)
        ->and($invoice->total)->toBe('1000.00');

    $matched = supplierBillingService()->runMatch($invoice);

    expect($matched->match_status)->toBe(MatchStatus::Matched)
        ->and($matched->status)->toBe(SupplierInvoiceStatus::Matching)
        ->and((float) $matched->variance_amount)->toBe(0.0);

    $approved = supplierBillingService()->approve($matched, $user);

    expect($approved->status)->toBe(SupplierInvoiceStatus::Approved)
        ->and($approved->approved_by)->toBe($user->id)
        ->and($supplier->refresh()->balance)->toBe('1000.00');

    $payment = supplierBillingService()->recordPayment($supplier, $method, 1000.0, $user, 'BANK-REF');

    expect($payment->number)->toStartWith('SPAY-');

    $allocated = supplierBillingService()->allocatePayment($payment, [$approved->id => 1000.0]);

    expect($allocated->allocations)->toHaveCount(1)
        ->and($approved->refresh()->status)->toBe(SupplierInvoiceStatus::Paid)
        ->and($approved->paid_total)->toBe('1000.00')
        ->and($supplier->refresh()->balance)->toBe('0.00')
        ->and(CostAdjustment::query()->count())->toBe(0);
});

it('invoices accepted quantities across two partial receipts', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = supplierBillingApprovedOrder($supplier, $warehouse, $user, $variant, 10, 100.0);
    $orderItem = supplierBillingOrderItem($order, $variant);

    $first = supplierBillingReceiving()->createFromOrder($order, $user);
    supplierBillingReceiving()->recordLine($first, $variant, 4, 4, 0, 100.0, $orderItem);
    supplierBillingReceiving()->post($first, $user);

    $second = supplierBillingReceiving()->createFromOrder($order->refresh(), $user);
    supplierBillingReceiving()->post($second, $user);

    $invoice = supplierBillingService()->createFromReceipts(
        $supplier, [$first->id, $second->id], 'SUP-INV-002', $user,
    );

    expect($invoice->items)->toHaveCount(2)
        ->and($invoice->items->sum('quantity'))->toBe(10)
        ->and($invoice->total)->toBe('1000.00');

    $matched = supplierBillingService()->runMatch($invoice);

    expect($matched->match_status)->toBe(MatchStatus::Matched)
        ->and((float) $matched->variance_amount)->toBe(0.0);

    expect(supplierBillingService()->approve($matched, $user)->status)
        ->toBe(SupplierInvoiceStatus::Approved);
});

it('invoices only the accepted quantity when goods arrive damaged', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = supplierBillingApprovedOrder($supplier, $warehouse, $user, $variant, 10, 100.0);
    $receipt = supplierBillingReceiptFor($order, $user, $variant, 10, 7, 3);

    $invoice = supplierBillingService()->createFromReceipts(
        $supplier, [$receipt->id], 'SUP-INV-003', $user,
    );

    expect($invoice->items)->toHaveCount(1)
        ->and($invoice->items->first()->quantity)->toBe(7)
        ->and($invoice->total)->toBe('700.00');

    $matched = supplierBillingService()->runMatch($invoice);

    expect($matched->match_status)->toBe(MatchStatus::Matched);

    supplierBillingService()->approve($matched, $user);

    expect(supplierBillingStock($variant, $warehouse)->on_hand)->toBe(7)
        ->and(supplierBillingStock($variant, $warehouse)->damaged)->toBe(3);
});

it('invoices a shortage without treating it as a variance', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = supplierBillingApprovedOrder($supplier, $warehouse, $user, $variant, 10, 100.0);
    $receipt = supplierBillingReceiptFor($order, $user, $variant, 8, 8);

    expect($receipt->items->first()->quantity_short)->toBe(2);

    $invoice = supplierBillingService()->createFromReceipts(
        $supplier, [$receipt->id], 'SUP-INV-004', $user,
    );

    $matched = supplierBillingService()->runMatch($invoice);

    expect($matched->match_status)->toBe(MatchStatus::Matched)
        ->and($invoice->refresh()->total)->toBe('800.00');
});

it('matches a small cost variance within tolerance and posts a cost adjustment', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = supplierBillingApprovedOrder($supplier, $warehouse, $user, $variant, 10, 100.0);
    $receipt = supplierBillingReceiveInFull($order, $user);
    $receiptItem = $receipt->items->first();

    $invoice = supplierBillingService()->createInvoice($supplier, 'SUP-INV-005', [
        'purchase_order_id' => $order->id,
    ], [[
        'variant' => $variant,
        'quantity' => 10,
        'unit_cost' => 100.5,
        'tax_rate' => 0,
        'goods_receipt_item_id' => $receiptItem->id,
        'purchase_order_item_id' => supplierBillingOrderItem($order, $variant)->id,
    ]], $user);

    $matched = supplierBillingService()->runMatch($invoice);

    expect($matched->match_status)->toBe(MatchStatus::Matched)
        ->and((float) $matched->variance_amount)->toBe(5.0);

    $approved = supplierBillingService()->approve($matched, $user);

    expect($approved->status)->toBe(SupplierInvoiceStatus::Approved)
        ->and($matched->items->first()->variance_note)->not->toBeNull();

    $adjustment = CostAdjustment::query()->sole();

    expect($adjustment->old_average_cost)->toBe('100.0000')
        ->and($adjustment->new_average_cost)->toBe('100.5000')
        ->and($adjustment->quantity_affected)->toBe(10)
        ->and($adjustment->adjustment_amount)->toBe('5.00')
        ->and($variant->refresh()->average_cost)->toBe('100.5000');
});

it('requires manager approval and a reason for a variance beyond tolerance', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = supplierBillingApprovedOrder($supplier, $warehouse, $user, $variant, 10, 100.0);
    $receipt = supplierBillingReceiveInFull($order, $user);
    $receiptItem = $receipt->items->first();

    $invoice = supplierBillingService()->createInvoice($supplier, 'SUP-INV-006', [
        'purchase_order_id' => $order->id,
    ], [[
        'variant' => $variant,
        'quantity' => 10,
        'unit_cost' => 110.0,
        'tax_rate' => 0,
        'goods_receipt_item_id' => $receiptItem->id,
        'purchase_order_item_id' => supplierBillingOrderItem($order, $variant)->id,
    ]], $user);

    $matched = supplierBillingService()->runMatch($invoice);

    expect($matched->match_status)->toBe(MatchStatus::Variance)
        ->and((float) $matched->variance_amount)->toBe(100.0);

    expect(fn () => supplierBillingService()->approve($matched, $user, 'Supplier price increase'))
        ->toThrow(MatchingVarianceException::class);

    expect(fn () => supplierBillingService()->approve($matched, $user))
        ->toThrow(InvalidArgumentException::class);

    $approver = User::factory()->create();
    $approver->givePermissionTo('approve-invoice-variance');

    expect(fn () => supplierBillingService()->approve($matched, $approver))
        ->toThrow(InvalidArgumentException::class);

    $approved = supplierBillingService()->approve($matched, $approver, 'Supplier price increase');

    expect($approved->status)->toBe(SupplierInvoiceStatus::ApprovedWithVariance)
        ->and($approved->notes)->toContain('Supplier price increase')
        ->and($approved->items->first()->unit_cost)->toBe('110.0000');

    $adjustment = CostAdjustment::query()->sole();

    expect($adjustment->adjustment_amount)->toBe('100.00')
        ->and($variant->refresh()->average_cost)->toBe('110.0000');

    $again = supplierBillingService()->applyLateCostAdjustment($approved, $approver);

    expect($again)->toHaveCount(0)
        ->and(CostAdjustment::query()->count())->toBe(1);
});

it('keeps supplier payments behind a phase 2 feature flag', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $method = PaymentMethod::factory()->create();

    expect(fn () => supplierBillingService()->recordPayment($supplier, $method, 100.0, $user))
        ->toThrow(LogicException::class);

    config(['features.supplier_payments' => true]);

    $payment = supplierBillingService()->recordPayment($supplier, $method, 100.0, $user, 'CASH-1');

    expect($payment->amount)->toBe('100.00')
        ->and($payment->reference)->toBe('CASH-1')
        ->and($supplier->refresh()->balance)->toBe('-100.00');
});

it('limits allocations to the payment unallocated amount and the invoice outstanding amount', function () {
    config(['features.supplier_payments' => true]);

    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $method = PaymentMethod::factory()->create();

    $first = SupplierInvoice::factory()->approved()->create([
        'supplier_id' => $supplier->id,
        'total' => 400,
        'paid_total' => 0,
    ]);

    $second = SupplierInvoice::factory()->approved()->create([
        'supplier_id' => $supplier->id,
        'total' => 100,
        'paid_total' => 0,
    ]);

    $payment = supplierBillingService()->recordPayment($supplier, $method, 1000.0, $user);

    expect(fn () => supplierBillingService()->allocatePayment($payment, [$first->id => 500.0]))
        ->toThrow(InvalidArgumentException::class);

    $payment = supplierBillingService()->allocatePayment($payment, [$first->id => 300.0]);

    expect($first->refresh()->status)->toBe(SupplierInvoiceStatus::PartiallyPaid)
        ->and($first->paid_total)->toBe('300.00')
        ->and($payment->allocations)->toHaveCount(1);

    expect(fn () => supplierBillingService()->allocatePayment($payment, [$first->id => 200.0]))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => supplierBillingService()->allocatePayment($payment, [$second->id => 200.0]))
        ->toThrow(InvalidArgumentException::class);

    supplierBillingService()->allocatePayment($payment, [$first->id => 100.0]);

    expect($first->refresh()->status)->toBe(SupplierInvoiceStatus::Paid)
        ->and($first->paid_total)->toBe('400.00');

    supplierBillingService()->allocatePayment($payment, [$second->id => 100.0]);

    expect($second->refresh()->status)->toBe(SupplierInvoiceStatus::Paid)
        ->and($second->paid_total)->toBe('100.00')
        ->and((float) SupplierPayment::query()->withSum('allocations', 'amount')->sole()->allocations_sum_amount)->toBe(500.0);
});

it('stores freight and other purchase expenses separately from item cost', function () {
    $user = User::factory()->create();
    $supplier = Supplier::factory()->create();
    $warehouse = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 0, 'last_purchase_cost' => null]);

    $order = supplierBillingApprovedOrder($supplier, $warehouse, $user, $variant, 10, 100.0);
    $receipt = supplierBillingReceiveInFull($order, $user);

    $invoice = supplierBillingService()->createFromReceipts(
        $supplier, [$receipt->id], 'SUP-INV-007', $user,
    );

    $approved = supplierBillingService()->approve(
        supplierBillingService()->runMatch($invoice), $user,
    );

    $expense = supplierBillingService()->addExpense(
        PurchaseExpenseType::Freight, 150.0, $user, $receipt, $approved,
    );

    expect($expense->type)->toBe(PurchaseExpenseType::Freight)
        ->and($expense->amount)->toBe('150.00')
        ->and($expense->supplier_id)->toBe($supplier->id)
        ->and($expense->goods_receipt_id)->toBe($receipt->id)
        ->and($expense->supplier_invoice_id)->toBe($approved->id)
        ->and($expense->is_allocated)->toBeFalse()
        ->and($approved->refresh()->total)->toBe('1000.00')
        ->and($variant->refresh()->average_cost)->toBe('100.0000')
        ->and(PurchaseExpense::query()->count())->toBe(1);
});

it('reconciles the supplier balance from invoices, payments and settled returns and ages the payables', function () {
    $supplier = Supplier::factory()->create();

    SupplierInvoice::factory()->approved()->create([
        'supplier_id' => $supplier->id,
        'total' => 500,
        'paid_total' => 0,
        'due_date' => today(),
    ]);

    SupplierInvoice::factory()->approved()->create([
        'supplier_id' => $supplier->id,
        'total' => 300,
        'paid_total' => 0,
        'due_date' => today()->subDays(40),
    ]);

    SupplierInvoice::factory()->approved()->create([
        'supplier_id' => $supplier->id,
        'total' => 200,
        'paid_total' => 0,
        'due_date' => today()->subDays(100),
    ]);

    SupplierPayment::factory()->create([
        'supplier_id' => $supplier->id,
        'amount' => 300,
    ]);

    SupplierReturn::factory()->create([
        'supplier_id' => $supplier->id,
        'status' => SupplierReturnStatus::Settled,
        'total_value' => 120,
        'credit_amount' => 100,
    ]);

    $refreshed = supplierBillingService()->refreshSupplierBalance($supplier);
    $aging = supplierBillingService()->agingReport($supplier);

    expect($refreshed->balance)->toBe('600.00')
        ->and($supplier->refresh()->balance)->toBe('600.00')
        ->and($aging['buckets'])->toBe([
            '0-30' => 500.0,
            '31-60' => 300.0,
            '61-90' => 0.0,
            '90+' => 200.0,
        ])
        ->and($aging['total'])->toBe(1000.0)
        ->and($aging['invoices'])->toHaveCount(3);
});
