<?php

namespace App\Services\Inventory;

use App\Enums\StockMovementType;
use App\Enums\TransferStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\ProductVariant;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Core\DocumentNumberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class TransferService
{
    public function __construct(
        private StockService $stock,
        private DocumentNumberService $numbers,
        private CostingService $costing,
    ) {}

    /**
     * Create a draft transfer. Drafts never touch stock.
     *
     * @param  array<int, array{variant?: int|string|ProductVariant, quantity?: int, qty?: int, note?: string|null}>  $lines
     */
    public function create(Warehouse $from, Warehouse $to, array $lines, User $by, ?string $notes = null): StockTransfer
    {
        if ((int) $from->getKey() === (int) $to->getKey()) {
            throw new InvalidArgumentException('The source and destination warehouses must be different.');
        }

        $normalized = $this->normalizeLines($lines);

        return DB::transaction(function () use ($from, $to, $normalized, $by, $notes): StockTransfer {
            $transfer = StockTransfer::query()->create([
                'number' => $this->numbers->next('stock_transfer'),
                'from_warehouse_id' => $from->getKey(),
                'to_warehouse_id' => $to->getKey(),
                'status' => TransferStatus::Draft,
                'requested_by' => $by->getKey(),
                'approved_by' => null,
                'sent_by' => null,
                'received_by' => null,
                'approved_at' => null,
                'sent_at' => null,
                'received_at' => null,
                'notes' => $notes,
            ]);

            $transfer->items()->createMany(array_map(
                fn (array $line): array => [
                    'product_variant_id' => $line['variant']->getKey(),
                    'quantity_requested' => $line['quantity'],
                    'quantity_sent' => 0,
                    'quantity_received' => 0,
                    'quantity_damaged' => 0,
                    'unit_cost' => 0,
                    'note' => $line['note'],
                ],
                $normalized,
            ));

            return $transfer->load('items');
        });
    }

    /**
     * Replace the lines of a draft transfer. The header and number are kept.
     *
     * @param  array<int, array{variant?: int|string|ProductVariant, quantity?: int, qty?: int, note?: string|null}>  $lines
     */
    public function updateDraft(StockTransfer $transfer, array $lines): StockTransfer
    {
        $normalized = $this->normalizeLines($lines);

        return DB::transaction(function () use ($transfer, $normalized): StockTransfer {
            $locked = $this->lock($transfer);

            if ($locked->status !== TransferStatus::Draft) {
                throw new InvalidArgumentException('Only a draft transfer can be edited.');
            }

            $locked->items()->delete();

            $locked->items()->createMany(array_map(
                fn (array $line): array => [
                    'product_variant_id' => $line['variant']->getKey(),
                    'quantity_requested' => $line['quantity'],
                    'quantity_sent' => 0,
                    'quantity_received' => 0,
                    'quantity_damaged' => 0,
                    'unit_cost' => 0,
                    'note' => $line['note'],
                ],
                $normalized,
            ));

            return $locked->load('items');
        });
    }

    public function approve(StockTransfer $transfer, User $by): StockTransfer
    {
        $this->authorize($by, 'approve-transfer');

        return DB::transaction(function () use ($transfer, $by): StockTransfer {
            $locked = $this->lock($transfer);
            $this->transition($locked, TransferStatus::Approved);

            if ($locked->items()->count() === 0) {
                throw new InvalidArgumentException('A transfer needs at least one line before approval.');
            }

            $locked->approved_by = $by->getKey();
            $locked->approved_at = now();
            $locked->save();

            return $locked->load('items');
        });
    }

    /**
     * Move stock out of the source warehouse. The units now exist only on the
     * transfer document until they are received. The item cost is snapshotted
     * from the company-wide average; the average itself never changes.
     *
     * @param  array<int, int>|null  $sentQuantities  item id => quantity to send (missing item ids send 0)
     */
    public function send(StockTransfer $transfer, User $by, ?array $sentQuantities = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $by, $sentQuantities): StockTransfer {
            $locked = $this->lock($transfer);
            $this->transition($locked, TransferStatus::Sent);

            $items = $locked->items()->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException('A transfer needs at least one line before it can be sent.');
            }

            $this->assertKnownItemIds($items, $sentQuantities);

            $quantities = [];

            foreach ($items as $item) {
                $quantity = $sentQuantities === null
                    ? (int) $item->quantity_requested
                    : (int) ($sentQuantities[$item->getKey()] ?? 0);

                if ($quantity < 0) {
                    throw new InvalidArgumentException('A sent quantity cannot be negative.');
                }

                if ($quantity > (int) $item->quantity_requested) {
                    throw new InvalidArgumentException(
                        "Transfer line {$item->getKey()} cannot send {$quantity} of {$item->quantity_requested} requested."
                    );
                }

                $quantities[$item->getKey()] = $quantity;
            }

            $available = array_filter($quantities, fn (int $quantity): bool => $quantity > 0);

            if ($available === []) {
                throw new InvalidArgumentException('At least one line must be sent.');
            }

            $from = Warehouse::withTrashed()->findOrFail($locked->from_warehouse_id);

            $this->stock->assertAvailable($from, array_map(
                fn (int $itemId, int $quantity): array => [
                    'variant' => $items->firstWhere('id', $itemId)->product_variant_id,
                    'qty' => $quantity,
                ],
                array_keys($available),
                array_values($available),
            ));

            foreach ($items as $item) {
                $quantity = $quantities[$item->getKey()];

                $item->quantity_sent = $quantity;
                $item->quantity_received = 0;
                $item->quantity_damaged = 0;

                if ($quantity > 0) {
                    $variant = ProductVariant::withTrashed()->findOrFail($item->product_variant_id);
                    $unitCost = $this->costing->currentCost($variant);

                    $item->unit_cost = $unitCost;
                    $item->save();

                    $this->stock->decrease(
                        $variant, $from, $quantity, StockMovementType::TransferOut,
                        $locked, $unitCost, "Transfer {$locked->number} sent",
                    );
                } else {
                    $item->save();
                }
            }

            $locked->sent_by = $by->getKey();
            $locked->sent_at = now();
            $locked->save();

            return $locked->load('items');
        });
    }

    /**
     * Receive a sent transfer. Quantities that were sent but neither received
     * nor marked damaged stay on the document as a discrepancy (the accessor
     * on the line computes sent - received - damaged).
     *
     * @param  array<int, array{received?: int, damaged?: int}>  $received  item id => quantities
     */
    public function receive(StockTransfer $transfer, array $received, User $by): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $received, $by): StockTransfer {
            $locked = $this->lock($transfer);
            $this->transition($locked, TransferStatus::Received);

            $items = $locked->items()->orderBy('id')->get();
            $knownItemIds = $items->pluck('id')->map(fn ($id): int => (int) $id)->all();

            foreach (array_keys($received) as $itemId) {
                if (! in_array((int) $itemId, $knownItemIds, true)) {
                    throw new InvalidArgumentException("Transfer line {$itemId} does not belong to this transfer.");
                }
            }

            $to = Warehouse::withTrashed()->findOrFail($locked->to_warehouse_id);

            foreach ($items as $item) {
                $sent = (int) $item->quantity_sent;

                if ($sent > 0 && ! array_key_exists($item->getKey(), $received)) {
                    throw new InvalidArgumentException(
                        "Missing received quantities for transfer line {$item->getKey()}."
                    );
                }

                $quantities = $received[$item->getKey()] ?? [];
                $receivedQuantity = (int) ($quantities['received'] ?? 0);
                $damagedQuantity = (int) ($quantities['damaged'] ?? 0);

                if ($receivedQuantity < 0 || $damagedQuantity < 0) {
                    throw new InvalidArgumentException('Received and damaged quantities cannot be negative.');
                }

                if ($receivedQuantity + $damagedQuantity > $sent) {
                    throw new InvalidArgumentException(
                        "Transfer line {$item->getKey()} cannot receive more than the {$sent} units sent."
                    );
                }

                $item->quantity_received = $receivedQuantity;
                $item->quantity_damaged = $damagedQuantity;
                $item->save();

                $shortfall = $sent - $receivedQuantity - $damagedQuantity;

                if ($shortfall > 0) {
                    $this->appendNote(
                        $locked,
                        "Shortage on transfer line {$item->getKey()}: {$shortfall} of {$sent} units not received.",
                    );
                }

                if ($receivedQuantity + $damagedQuantity === 0) {
                    continue;
                }

                $variant = ProductVariant::withTrashed()->findOrFail($item->product_variant_id);
                $unitCost = (float) $item->unit_cost;

                $this->stock->increase(
                    $variant, $to, $receivedQuantity + $damagedQuantity, StockMovementType::TransferIn,
                    $locked, $unitCost, "Transfer {$locked->number} received",
                );

                if ($damagedQuantity > 0) {
                    $this->stock->markDamaged(
                        $variant, $to, $damagedQuantity, $locked,
                        "Damaged on transfer {$locked->number}",
                    );
                }
            }

            $locked->received_by = $by->getKey();
            $locked->received_at = now();
            $locked->save();

            return $locked->load('items');
        });
    }

    public function cancel(StockTransfer $transfer, User $by, string $reason): StockTransfer
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($transfer, $by, $reason): StockTransfer {
            $locked = $this->lock($transfer);
            $this->transition($locked, TransferStatus::Cancelled);

            $this->appendNote($locked, "Cancelled by {$by->name}: {$reason}");
            $locked->save();

            return $locked->load('items');
        });
    }

    private function lock(StockTransfer $transfer): StockTransfer
    {
        return StockTransfer::query()->whereKey($transfer->getKey())->lockForUpdate()->firstOrFail();
    }

    private function transition(Model $model, TransferStatus $to): void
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
     * @param  array<int, array{variant?: int|string|ProductVariant, quantity?: int, qty?: int, note?: string|null}>  $lines
     * @return array<int, array{variant: ProductVariant, quantity: int, note: string|null}>
     */
    private function normalizeLines(array $lines): array
    {
        $normalized = [];
        $seen = [];

        foreach ($lines as $line) {
            $variant = $line['variant'] ?? null;

            if (! $variant instanceof ProductVariant) {
                $variantId = (int) $variant;

                if ($variantId <= 0) {
                    throw new InvalidArgumentException('Each transfer line needs a valid variant.');
                }

                $variant = ProductVariant::withTrashed()->findOrFail($variantId);
            }

            if (isset($seen[$variant->getKey()])) {
                throw new InvalidArgumentException('Each variant may only appear once on a transfer.');
            }

            $quantity = (int) ($line['quantity'] ?? $line['qty'] ?? 0);

            if ($quantity <= 0) {
                throw new InvalidArgumentException('Each transfer line needs a positive quantity.');
            }

            $seen[$variant->getKey()] = true;

            $normalized[] = [
                'variant' => $variant,
                'quantity' => $quantity,
                'note' => $line['note'] ?? null,
            ];
        }

        if ($normalized === []) {
            throw new InvalidArgumentException('A transfer needs at least one line.');
        }

        return $normalized;
    }

    /**
     * @param  Collection<int, StockTransferItem>  $items
     * @param  array<int, int>|null  $sentQuantities
     */
    private function assertKnownItemIds(Collection $items, ?array $sentQuantities): void
    {
        if ($sentQuantities === null) {
            return;
        }

        $known = $items->pluck('id')->map(fn ($id): int => (int) $id)->all();

        foreach (array_keys($sentQuantities) as $itemId) {
            if (! in_array((int) $itemId, $known, true)) {
                throw new InvalidArgumentException("Transfer line {$itemId} does not belong to this transfer.");
            }
        }
    }

    private function appendNote(Model $model, string $note): void
    {
        $existing = trim((string) $model->notes);
        $model->notes = $existing === '' ? $note : $existing."\n".$note;
    }
}
