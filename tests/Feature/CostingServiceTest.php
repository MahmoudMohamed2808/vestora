<?php

use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\CostingService;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\DB;

function costingService(): CostingService
{
    return app(CostingService::class);
}

function costingVariant(float $averageCost = 0): ProductVariant
{
    return ProductVariant::factory()->create([
        'average_cost' => $averageCost,
        'last_purchase_cost' => null,
    ]);
}

function costingStock(ProductVariant $variant, Warehouse $warehouse, int $quantity): void
{
    app(StockService::class)->increase(
        $variant, $warehouse, $quantity, StockMovementType::OpeningBalance,
    );
}

it('applies the worked weighted-average example: 10 at 200 then 10 at 240 becomes 220', function () {
    $variant = costingVariant();
    $warehouse = Warehouse::factory()->create();
    $service = costingService();

    expect($service->applyReceipt($variant, 10, 200.0))->toBe(200.0);
    costingStock($variant, $warehouse, 10);

    expect($service->applyReceipt($variant, 10, 240.0))->toBe(220.0);
    costingStock($variant, $warehouse, 10);

    $variant->refresh();

    expect($service->currentCost($variant))->toBe(220.0)
        ->and($variant->average_cost)->toBe('220.0000')
        ->and($variant->last_purchase_cost)->toBe('240.0000');
});

it('uses the received cost as the average when there is zero existing stock', function () {
    $variant = costingVariant();

    $average = costingService()->applyReceipt($variant, 8, 149.5);

    expect($average)->toBe(149.5)
        ->and(costingService()->currentCost($variant))->toBe(149.5)
        ->and($variant->refresh()->average_cost)->toBe('149.5000');
});

it('rounds fractional averages to four decimals after a single calculation', function () {
    $variant = costingVariant();
    $warehouse = Warehouse::factory()->create();
    $service = costingService();

    $service->applyReceipt($variant, 3, 10.1234);
    costingStock($variant, $warehouse, 3);

    $average = $service->applyReceipt($variant, 2, 10.9876);

    // (3 * 10.1234 + 2 * 10.9876) / 5 = 10.46908 -> 10.4691
    expect($average)->toBe(10.4691)
        ->and($service->currentCost($variant))->toBe(10.4691);

    costingStock($variant, $warehouse, 2);

    $next = $service->applyReceipt($variant, 5, 10.0001);

    // (5 * 10.4691 + 5 * 10.0001) / 10 = 10.2346
    expect($next)->toBe(10.2346);
});

it('updates the supplier last cost for the received supplier', function () {
    $product = Product::factory()->create();
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'average_cost' => 0,
        'last_purchase_cost' => null,
    ]);
    $supplier = Supplier::factory()->create();
    $otherSupplier = Supplier::factory()->create();

    $product->suppliers()->attach($supplier->id, ['last_cost' => 50]);
    $product->suppliers()->attach($otherSupplier->id, ['last_cost' => 60]);

    costingService()->applyReceipt($variant, 4, 77.7777, $supplier);

    $pivot = DB::table('product_supplier')
        ->where('product_id', $product->id)
        ->where('supplier_id', $supplier->id)
        ->first();
    $otherPivot = DB::table('product_supplier')
        ->where('product_id', $product->id)
        ->where('supplier_id', $otherSupplier->id)
        ->first();

    expect((float) $pivot->last_cost)->toBe(77.7777)
        ->and((float) $otherPivot->last_cost)->toBe(60.0)
        ->and($variant->refresh()->last_purchase_cost)->toBe('77.7777');
});

it('records a dated cost adjustment without changing old sale rows', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $seller = Supplier::factory()->create();
    $invoice = SupplierInvoice::factory()->create([
        'supplier_id' => $seller->id,
        'approved_by' => $user->id,
    ]);
    $variant = costingVariant();
    $warehouse = Warehouse::factory()->create();
    $service = costingService();

    $service->applyReceipt($variant, 10, 100.0, $seller);
    costingStock($variant, $warehouse, 10);

    $saleItem = SaleItem::factory()->create([
        'product_variant_id' => $variant->id,
        'unit_cost' => 100,
    ]);

    $adjustment = $service->adjust($variant, 120.0, 10, 'Late invoice price', $invoice);

    expect($adjustment->old_average_cost)->toBe('100.0000')
        ->and($adjustment->new_average_cost)->toBe('120.0000')
        ->and((float) $adjustment->adjustment_amount)->toBe(200.0)
        ->and($adjustment->quantity_affected)->toBe(10)
        ->and($adjustment->reason)->toBe('Late invoice price')
        ->and($adjustment->supplier_invoice_id)->toBe($invoice->id)
        ->and($adjustment->created_by)->toBe($user->id)
        ->and($adjustment->applied_at)->not->toBeNull()
        ->and($service->currentCost($variant))->toBe(120.0)
        ->and($saleItem->refresh()->unit_cost)->toBe('100.0000');
});

it('spreads a partial cost correction over the stock still on hand', function () {
    $user = User::factory()->create();
    $variant = costingVariant();
    $warehouse = Warehouse::factory()->create();
    $service = costingService();

    $service->applyReceipt($variant, 10, 100.0);
    costingStock($variant, $warehouse, 10);

    $adjustment = $service->adjust($variant, 140.0, 5, 'Corrected five units', by: $user);

    // 100 + (140 - 100) * 5 / 10 = 120
    expect($adjustment->new_average_cost)->toBe('120.0000')
        ->and((float) $adjustment->adjustment_amount)->toBe(200.0)
        ->and($service->currentCost($variant))->toBe(120.0)
        ->and($adjustment->created_by)->toBe($user->id);
});

it('values stock company wide, per warehouse and per branch', function () {
    $branch = Branch::factory()->create();
    $branchWarehouse = Warehouse::factory()->create(['branch_id' => $branch->id]);
    $otherWarehouse = Warehouse::factory()->create();
    $service = costingService();

    $first = costingVariant();
    $service->applyReceipt($first, 10, 100.0);
    costingStock($first, $branchWarehouse, 10);

    $second = costingVariant();
    $service->applyReceipt($second, 3, 50.0);
    costingStock($second, $branchWarehouse, 3);

    $third = costingVariant();
    $service->applyReceipt($third, 5, 40.0);
    costingStock($third, $otherWarehouse, 5);

    expect($service->stockValue())->toBe(1350.0)
        ->and($service->stockValue($branchWarehouse))->toBe(1150.0)
        ->and($service->stockValue(branch: $branch))->toBe(1150.0)
        ->and($service->stockValue($otherWarehouse))->toBe(200.0);
});

it('leaves the average and last cost unchanged for a zero-quantity receipt', function () {
    $variant = costingVariant(150.0);
    $variant->update(['last_purchase_cost' => 140.0]);
    $warehouse = Warehouse::factory()->create();
    $service = costingService();

    costingStock($variant, $warehouse, 10);

    $average = $service->applyReceipt($variant, 0, 999.0);

    $variant->refresh();

    expect($average)->toBe(150.0)
        ->and($variant->average_cost)->toBe('150.0000')
        ->and($variant->last_purchase_cost)->toBe('140.0000')
        ->and($service->stockValue())->toBe(1500.0);
});

it('keeps the average and records the adjustment when no stock is on hand', function () {
    $user = User::factory()->create();
    $variant = costingVariant(90.0);
    $service = costingService();

    $adjustment = $service->adjust($variant, 120.0, 5, 'No stock to revalue', by: $user);

    expect($adjustment->old_average_cost)->toBe('90.0000')
        ->and($adjustment->new_average_cost)->toBe('90.0000')
        ->and((float) $adjustment->adjustment_amount)->toBe(150.0)
        ->and($service->currentCost($variant))->toBe(90.0)
        ->and($service->stockValue())->toBe(0.0);
});

it('leaves the average unchanged when stock moves between warehouses', function () {
    $variant = costingVariant();
    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $costing = costingService();
    $stock = app(StockService::class);

    $costing->applyReceipt($variant, 10, 200.0);
    $stock->increase($variant, $from, 10, StockMovementType::OpeningBalance);

    $stock->decrease($variant, $from, 4, StockMovementType::TransferOut);
    $stock->increase($variant, $to, 4, StockMovementType::TransferIn);

    expect($costing->currentCost($variant))->toBe(200.0);
});
