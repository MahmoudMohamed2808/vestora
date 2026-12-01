<?php

namespace App\Services\Purchasing;

use App\Enums\GoodsReceiptStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\BackInStockRequest;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Core\DocumentNumberService;
use App\Services\Inventory\CostingService;
use App\Services\Inventory\StockService;
use App\Services\Storefront\BackInStockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReceivingService
{
    public function __construct(
        private StockService $stock,
        private CostingService $costing,
        private DocumentNumberService $numbers,
        private BackInStockService $backInStock,
    ) {}

    public function createFromOrder(PurchaseOrder $order, User $by): GoodsReceipt
    {
        return DB::transaction(function () use ($order, $by): GoodsReceipt {
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [
                PurchaseOrderStatus::Approved,
                PurchaseOrderStatus::Sent,
                PurchaseOrderStatus::PartiallyReceived,
            ], true)) {
                throw new InvalidArgumentException(
                    "Purchase order {$locked->number} is not open for receiving."
                );
            }

            $pending = $locked->items()
                ->whereColumn('quantity_received', '<', 'quantity_ordered')
                ->orderBy('id')
                ->get();

            if ($pending->isEmpty()) {
                throw new InvalidArgumentException("Purchase order {$locked->number} has nothing left to receive.");
            }

            $receipt = GoodsReceipt::query()->create([
                'number' => $this->numbers->next('goods_receipt'),
                'purchase_order_id' => $locked->getKey(),
                'supplier_id' => $locked->supplier_id,
                'warehouse_id' => $locked->warehouse_id,
                'status' => GoodsReceiptStatus::Inspecting,
                'supplier_delivery_note' => null,
                'received_at' => now(),
                'received_by' => $by->getKey(),
                'posted_by' => null,
                'posted_at' => null,
                'notes' => null,
            ]);

            foreach ($pending as $item) {
                $remaining = max(0, $item->quantity_ordered - $item->quantity_received);

                $receipt->items()->create([
                    'purchase_order_item_id' => $item->getKey(),
                    'product_variant_id' => $item->product_variant_id,
                    'quantity_received' => $remaining,
                    'quantity_accepted' => $remaining,
                    'quantity_damaged' => 0,
                    'quantity_short' => 0,
                    'unit_cost' => $item->unit_cost,
                    'note' => null,
                ]);
            }

            return $receipt->load('items');
        });
    }

    public function createDirect(Supplier $supplier, Warehouse $warehouse, User $by): GoodsReceipt
    {
        return DB::transaction(fn (): GoodsReceipt => GoodsReceipt::query()->create([
            'number' => $this->numbers->next('goods_receipt'),
            'purchase_order_id' => null,
            'supplier_id' => $supplier->getKey(),
            'warehouse_id' => $warehouse->getKey(),
            'status' => GoodsReceiptStatus::Draft,
            'supplier_delivery_note' => null,
            'received_at' => now(),
            'received_by' => $by->getKey(),
            'posted_by' => null,
            'posted_at' => null,
            'notes' => null,
        ])->load('items'));
    }

    public function recordLine(
        GoodsReceipt $receipt, ProductVariant $variant, int $received, int $accepted, int $damaged,
        float $unitCost, ?PurchaseOrderItem $orderItem = null,
    ): GoodsReceiptItem {
        if ($received <= 0) {
            throw new InvalidArgumentException('The received quantity must be greater than zero.');
        }

        if ($accepted < 0 || $damaged < 0) {
            throw new InvalidArgumentException('Accepted and damaged quantities cannot be negative.');
        }

        if ($received !== $accepted + $damaged) {
            throw new InvalidArgumentException('Received quantity must equal accepted plus damaged quantity.');
        }

        if ($unitCost < 0) {
            throw new InvalidArgumentException('The unit cost cannot be negative.');
        }

        return DB::transaction(function () use ($receipt, $variant, $received, $accepted, $damaged, $unitCost, $orderItem): GoodsReceiptItem {
            $locked = GoodsReceipt::query()->whereKey($receipt->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [GoodsReceiptStatus::Draft, GoodsReceiptStatus::Inspecting], true)) {
                throw new InvalidArgumentException('A posted or cancelled receipt cannot be edited.');
            }

            if ($locked->status === GoodsReceiptStatus::Draft) {
                $locked->status = GoodsReceiptStatus::Inspecting;
                $locked->received_at ??= now();
                $locked->save();
            }

            $short = 0;

            if ($orderItem !== null) {
                $orderItem = PurchaseOrderItem::query()->whereKey($orderItem->getKey())->lockForUpdate()->firstOrFail();

                if ((int) $orderItem->purchase_order_id !== (int) $locked->purchase_order_id) {
                    throw new InvalidArgumentException('The order line does not belong to this receipt.');
                }

                if ((int) $orderItem->product_variant_id !== (int) $variant->getKey()) {
                    throw new InvalidArgumentException('The variant does not match the order line.');
                }

                $existing = $locked->items()
                    ->where('purchase_order_item_id', $orderItem->getKey())
                    ->first();

                $otherReceived = (int) $locked->items()
                    ->where('purchase_order_item_id', $orderItem->getKey())
                    ->when($existing !== null, fn ($query) => $query->whereKeyNot($existing->getKey()))
                    ->sum('quantity_received');

                $remaining = $orderItem->quantity_ordered - $orderItem->quantity_received - $otherReceived;

                if ($received > $remaining) {
                    throw new InvalidArgumentException(
                        "Over-receipt on order line {$orderItem->getKey()}: {$received} received but only {$remaining} remaining."
                    );
                }

                $short = max(0, $remaining - $received);
            }

            $existing ??= $locked->items()
                ->whereNull('purchase_order_item_id')
                ->where('product_variant_id', $variant->getKey())
                ->first();

            $attributes = [
                'purchase_order_item_id' => $orderItem?->getKey(),
                'product_variant_id' => $variant->getKey(),
                'quantity_received' => $received,
                'quantity_accepted' => $accepted,
                'quantity_damaged' => $damaged,
                'quantity_short' => $short,
                'unit_cost' => $unitCost,
            ];

            if ($existing !== null) {
                $existing->fill($attributes);
                $existing->save();
                $item = $existing;
            } else {
                $item = $locked->items()->create($attributes);
            }

            $receipt->refresh();

            return $item;
        });
    }

    public function post(GoodsReceipt $receipt, User $by): GoodsReceipt
    {
        return DB::transaction(function () use ($receipt, $by): GoodsReceipt {
            $locked = GoodsReceipt::query()->whereKey($receipt->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === GoodsReceiptStatus::Posted) {
                throw new InvalidArgumentException('A posted receipt is immutable.');
            }

            if (! in_array($locked->status, [GoodsReceiptStatus::Draft, GoodsReceiptStatus::Inspecting], true)) {
                throw new InvalidArgumentException('Only a draft or inspecting receipt can be posted.');
            }

            $items = $locked->items()->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException('A goods receipt needs at least one line before posting.');
            }

            $order = null;

            if ($locked->purchase_order_id !== null) {
                $order = PurchaseOrder::query()->whereKey($locked->purchase_order_id)->lockForUpdate()->firstOrFail();

                if (! in_array($order->status, [
                    PurchaseOrderStatus::Approved,
                    PurchaseOrderStatus::Sent,
                    PurchaseOrderStatus::PartiallyReceived,
                ], true)) {
                    throw new InvalidArgumentException("Purchase order {$order->number} is not open for receiving.");
                }
            }

            $this->assertReceivable($locked, $items, $order);

            $warehouse = Warehouse::withTrashed()->findOrFail($locked->warehouse_id);
            $supplier = Supplier::query()->findOrFail($locked->supplier_id);

            foreach ($items as $item) {
                if ($item->quantity_received !== $item->quantity_accepted + $item->quantity_damaged) {
                    throw new InvalidArgumentException(
                        "Receipt line {$item->getKey()} does not balance: received must equal accepted plus damaged."
                    );
                }

                $variant = ProductVariant::withTrashed()->findOrFail($item->product_variant_id);
                $unitCost = (float) $item->unit_cost;

                if ($item->quantity_accepted > 0) {
                    $this->costing->applyReceipt($variant, $item->quantity_accepted, $unitCost, $supplier);
                }

                if ($item->quantity_received > 0) {
                    $this->stock->increase(
                        $variant, $warehouse, $item->quantity_received, StockMovementType::PurchaseReceipt,
                        $locked, $unitCost, "Goods receipt {$locked->number}",
                    );
                }

                if ($item->quantity_damaged > 0) {
                    $this->stock->markDamaged(
                        $variant, $warehouse, $item->quantity_damaged, $locked,
                        "Damaged on goods receipt {$locked->number}",
                    );
                }

                if ($item->quantity_accepted > 0 && $this->hasPendingStockAlerts($variant)) {
                    $this->backInStock->notifyFor($variant);
                }
            }

            if ($order !== null) {
                $this->updateOrderQuantities($order, $items);
                $this->updateOrderStatus($order);
            }

            if ($locked->status === GoodsReceiptStatus::Draft) {
                if (! $locked->status->canTransitionTo(GoodsReceiptStatus::Inspecting)) {
                    throw InvalidStatusTransitionException::for($locked, $locked->status, GoodsReceiptStatus::Inspecting);
                }

                $locked->status = GoodsReceiptStatus::Inspecting;
            }

            if (! $locked->status->canTransitionTo(GoodsReceiptStatus::Posted)) {
                throw InvalidStatusTransitionException::for($locked, $locked->status, GoodsReceiptStatus::Posted);
            }

            $locked->status = GoodsReceiptStatus::Posted;
            $locked->posted_by = $by->getKey();
            $locked->posted_at = now();
            $locked->received_at ??= now();
            $locked->save();

            return $locked->load('items');
        });
    }

    public function cancel(GoodsReceipt $receipt, User $by): GoodsReceipt
    {
        return DB::transaction(function () use ($receipt): GoodsReceipt {
            $locked = GoodsReceipt::query()->whereKey($receipt->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [GoodsReceiptStatus::Draft, GoodsReceiptStatus::Inspecting], true)) {
                throw new InvalidArgumentException('Only a draft or inspecting receipt can be cancelled.');
            }

            $locked->status = GoodsReceiptStatus::Cancelled;
            $locked->save();

            return $locked->load('items');
        });
    }

    private function assertReceivable(GoodsReceipt $receipt, Collection $items, ?PurchaseOrder $order): void
    {
        $grouped = $items
            ->filter(fn (GoodsReceiptItem $item): bool => $item->purchase_order_item_id !== null)
            ->groupBy('purchase_order_item_id');

        foreach ($grouped as $orderItemId => $receiptItems) {
            $orderItem = PurchaseOrderItem::query()->whereKey($orderItemId)->lockForUpdate()->firstOrFail();

            if ($order === null || (int) $orderItem->purchase_order_id !== (int) $order->getKey()) {
                throw new InvalidArgumentException('A receipt line refers to an order that does not belong to this receipt.');
            }

            $receiptQty = (int) $receiptItems->sum('quantity_received');
            $remaining = $orderItem->quantity_ordered - $orderItem->quantity_received;

            if ($receiptQty > $remaining) {
                throw new InvalidArgumentException(
                    "Over-receipt on order line {$orderItem->getKey()}: {$receiptQty} received but only {$remaining} remaining."
                );
            }

            if ((int) $receiptItems->first()->product_variant_id !== (int) $orderItem->product_variant_id) {
                throw new InvalidArgumentException('A receipt line variant does not match its purchase order line.');
            }
        }
    }

    private function updateOrderQuantities(PurchaseOrder $order, Collection $items): void
    {
        $grouped = $items
            ->filter(fn (GoodsReceiptItem $item): bool => $item->purchase_order_item_id !== null)
            ->groupBy('purchase_order_item_id');

        foreach ($grouped as $orderItemId => $receiptItems) {
            $orderItem = PurchaseOrderItem::query()->whereKey($orderItemId)->lockForUpdate()->firstOrFail();

            $orderItem->quantity_received += (int) $receiptItems->sum('quantity_received');
            $orderItem->quantity_accepted += (int) $receiptItems->sum('quantity_accepted');
            $orderItem->save();
        }
    }

    private function updateOrderStatus(PurchaseOrder $order): void
    {
        $fullyReceived = $order->items()
            ->get()
            ->every(fn (PurchaseOrderItem $item): bool => $item->quantity_received >= $item->quantity_ordered);

        $target = $fullyReceived ? PurchaseOrderStatus::Received : PurchaseOrderStatus::PartiallyReceived;

        if ($order->status === $target) {
            return;
        }

        if (! $order->status->canTransitionTo($target)) {
            throw InvalidStatusTransitionException::for($order, $order->status, $target);
        }

        $order->status = $target;
        $order->save();
    }

    private function hasPendingStockAlerts(ProductVariant $variant): bool
    {
        return BackInStockRequest::query()
            ->where('product_variant_id', $variant->getKey())
            ->whereNull('notified_at')
            ->exists();
    }
}
