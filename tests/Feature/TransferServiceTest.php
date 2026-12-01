<?php

use App\Enums\StockMovementType;
use App\Enums\TransferStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use App\Services\Inventory\TransferService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function transferService(): TransferService
{
    return app(TransferService::class);
}

function transferStockLevel(ProductVariant $variant, Warehouse $warehouse): ?StockLevel
{
    return StockLevel::query()
        ->where('product_variant_id', $variant->id)
        ->where('warehouse_id', $warehouse->id)
        ->first();
}

function transferItemOf(StockTransfer $transfer, ProductVariant $variant)
{
    return $transfer->items()->where('product_variant_id', $variant->id)->sole();
}

function transferApprover(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo('approve-transfer');

    return $user;
}

it('runs a transfer through draft, approval, sending and receiving without touching stock early', function () {
    $approver = transferApprover();
    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create([
        'average_cost' => 250,
        'last_purchase_cost' => 250,
    ]);

    app(StockService::class)->increase($variant, $from, 10, StockMovementType::OpeningBalance);

    $transfer = transferService()->create($from, $to, [
        ['variant' => $variant, 'quantity' => 6, 'note' => 'Restock branch'],
    ], $approver);

    $item = transferItemOf($transfer, $variant);

    expect($transfer->status)->toBe(TransferStatus::Draft)
        ->and($transfer->number)->toStartWith('TRF-')
        ->and($transfer->requested_by)->toBe($approver->id)
        ->and($item->quantity_requested)->toBe(6)
        ->and($item->quantity_sent)->toBe(0)
        ->and(transferStockLevel($variant, $from)->on_hand)->toBe(10)
        ->and(transferStockLevel($variant, $to))->toBeNull();

    $transfer = transferService()->approve($transfer, $approver);

    expect($transfer->status)->toBe(TransferStatus::Approved)
        ->and($transfer->approved_by)->toBe($approver->id)
        ->and($transfer->approved_at)->not->toBeNull();

    $transfer = transferService()->send($transfer, $approver);
    $item = transferItemOf($transfer, $variant);

    expect($transfer->status)->toBe(TransferStatus::Sent)
        ->and($transfer->sent_by)->toBe($approver->id)
        ->and($item->quantity_sent)->toBe(6)
        ->and($item->unit_cost)->toBe('250.0000')
        ->and(transferStockLevel($variant, $from)->on_hand)->toBe(4)
        ->and(transferStockLevel($variant, $to))->toBeNull()
        ->and(StockMovement::query()->where('type', StockMovementType::TransferOut)->sole()->quantity)->toBe(-6)
        ->and($variant->refresh()->average_cost)->toBe('250.0000');

    $transfer = transferService()->receive($transfer, [
        $item->id => ['received' => 6, 'damaged' => 0],
    ], $approver);
    $item = transferItemOf($transfer, $variant);

    expect($transfer->status)->toBe(TransferStatus::Received)
        ->and($transfer->received_by)->toBe($approver->id)
        ->and($item->quantity_received)->toBe(6)
        ->and($item->quantity_damaged)->toBe(0)
        ->and($item->discrepancy)->toBe(0)
        ->and(transferStockLevel($variant, $from)->on_hand)->toBe(4)
        ->and(transferStockLevel($variant, $to)->on_hand)->toBe(6)
        ->and(StockMovement::query()->where('type', StockMovementType::TransferIn)->sole()->quantity)->toBe(6)
        ->and($variant->refresh()->average_cost)->toBe('250.0000');
});

it('replaces draft lines and only allows edits while draft', function () {
    $user = transferApprover();
    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $first = ProductVariant::factory()->create();
    $second = ProductVariant::factory()->create();

    $transfer = transferService()->create($from, $to, [
        ['variant' => $first, 'quantity' => 2],
    ], $user);

    $transfer = transferService()->updateDraft($transfer, [
        ['variant' => $first, 'quantity' => 4],
        ['variant' => $second, 'quantity' => 3],
    ]);

    expect($transfer->items)->toHaveCount(2)
        ->and(transferItemOf($transfer, $first)->quantity_requested)->toBe(4)
        ->and(transferItemOf($transfer, $second)->quantity_requested)->toBe(3)
        ->and(StockMovement::query()->count())->toBe(0);

    $transfer = transferService()->approve($transfer, $user);

    expect(fn () => transferService()->updateDraft($transfer, [
        ['variant' => $first, 'quantity' => 1],
    ]))->toThrow(InvalidArgumentException::class);
});

it('records a partial receive with damage as a discrepancy that is never lost', function () {
    $user = transferApprover();
    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 80]);

    app(StockService::class)->increase($variant, $from, 10, StockMovementType::OpeningBalance);

    $transfer = transferService()->create($from, $to, [
        ['variant' => $variant, 'quantity' => 10],
    ], $user);

    $transfer = transferService()->send(transferService()->approve($transfer, $user), $user);
    $item = transferItemOf($transfer, $variant);

    expect(transferStockLevel($variant, $from)->on_hand)->toBe(0)
        ->and($item->quantity_sent)->toBe(10);

    $transfer = transferService()->receive($transfer, [
        $item->id => ['received' => 6, 'damaged' => 2],
    ], $user);

    $item = transferItemOf($transfer, $variant);
    $destination = transferStockLevel($variant, $to);

    expect($item->quantity_received)->toBe(6)
        ->and($item->quantity_damaged)->toBe(2)
        ->and($item->discrepancy)->toBe(2)
        ->and($destination->on_hand)->toBe(6)
        ->and($destination->damaged)->toBe(2)
        ->and(transferStockLevel($variant, $from)->on_hand)->toBe(0)
        ->and($transfer->notes)->toContain('Shortage on transfer line')
        ->and($item->quantity_received + $item->quantity_damaged + $item->discrepancy)->toBe(10)
        ->and($variant->refresh()->average_cost)->toBe('80.0000');
});

it('never counts stock twice or loses it while in transit', function () {
    $user = transferApprover();
    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create(['average_cost' => 60]);

    app(StockService::class)->increase($variant, $from, 12, StockMovementType::OpeningBalance);

    $transfer = transferService()->create($from, $to, [
        ['variant' => $variant, 'quantity' => 7],
    ], $user);

    $transfer = transferService()->send(transferService()->approve($transfer, $user), $user);
    $item = transferItemOf($transfer, $variant);

    $source = transferStockLevel($variant, $from);

    expect($source->on_hand)->toBe(5)
        ->and(transferStockLevel($variant, $to))->toBeNull()
        ->and($source->on_hand + $item->quantity_sent)->toBe(12);

    $transfer = transferService()->receive($transfer, [
        $item->id => ['received' => 7, 'damaged' => 0],
    ], $user);

    $source = transferStockLevel($variant, $from);
    $destination = transferStockLevel($variant, $to);

    expect($source->on_hand + $destination->on_hand)->toBe(12)
        ->and($destination->damaged)->toBe(0)
        ->and(transferItemOf($transfer, $variant)->discrepancy)->toBe(0);
});

it('rejects receiving more than was sent and lines from another transfer', function () {
    $user = transferApprover();
    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create();

    app(StockService::class)->increase($variant, $from, 5, StockMovementType::OpeningBalance);

    $transfer = transferService()->create($from, $to, [
        ['variant' => $variant, 'quantity' => 5],
    ], $user);

    $transfer = transferService()->send(transferService()->approve($transfer, $user), $user);
    $item = transferItemOf($transfer, $variant);

    expect(fn () => transferService()->receive($transfer, [
        $item->id => ['received' => 4, 'damaged' => 2],
    ], $user))->toThrow(InvalidArgumentException::class);

    expect(fn () => transferService()->receive($transfer, [
        $item->id + 999 => ['received' => 5],
    ], $user))->toThrow(InvalidArgumentException::class);

    expect($transfer->refresh()->status)->toBe(TransferStatus::Sent);
});

it('requires the transfer approval permission', function () {
    $blocked = User::factory()->create();
    $approver = transferApprover();
    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create();

    $transfer = transferService()->create($from, $to, [
        ['variant' => $variant, 'quantity' => 1],
    ], $blocked);

    expect(fn () => transferService()->approve($transfer, $blocked))
        ->toThrow(AuthorizationException::class);

    expect(transferService()->approve($transfer, $approver)->status)->toBe(TransferStatus::Approved);
});

it('cancels only before sending and requires a reason', function () {
    $user = transferApprover();
    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $variant = ProductVariant::factory()->create();

    app(StockService::class)->increase($variant, $from, 5, StockMovementType::OpeningBalance);

    $transfer = transferService()->create($from, $to, [
        ['variant' => $variant, 'quantity' => 1],
    ], $user);

    expect(fn () => transferService()->cancel($transfer, $user, '   '))
        ->toThrow(InvalidArgumentException::class);

    $cancelled = transferService()->cancel($transfer, $user, 'Wrong branch');

    expect($cancelled->status)->toBe(TransferStatus::Cancelled)
        ->and($cancelled->notes)->toContain('Wrong branch');

    $second = transferService()->create($from, $to, [
        ['variant' => $variant, 'quantity' => 1],
    ], $user);

    $sent = transferService()->send(transferService()->approve($second, $user), $user);

    expect(fn () => transferService()->cancel($sent, $user, 'Too late'))
        ->toThrow(InvalidStatusTransitionException::class);
});
