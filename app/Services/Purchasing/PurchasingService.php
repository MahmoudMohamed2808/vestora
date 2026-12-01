<?php

namespace App\Services\Purchasing;

use App\Enums\PaymentTerms;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Core\DocumentNumberService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class PurchasingService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private ReceivingService $receiving,
    ) {}

    // Purchase requests
    public function createRequest(Warehouse $warehouse, array $lines, User $by, ?string $notes = null): PurchaseRequest
    {
        $items = array_map(fn (array $line): array => $this->requestLine($line), $lines);

        if ($items === []) {
            throw new InvalidArgumentException('A purchase request needs at least one line.');
        }

        return DB::transaction(function () use ($warehouse, $items, $by, $notes): PurchaseRequest {
            $request = PurchaseRequest::query()->create([
                'number' => $this->numbers->next('purchase_request'),
                'warehouse_id' => $warehouse->getKey(),
                'status' => PurchaseRequestStatus::Draft,
                'requested_by' => $by->getKey(),
                'approved_by' => null,
                'submitted_at' => null,
                'approved_at' => null,
                'notes' => $notes,
            ]);

            $request->items()->createMany($items);

            return $request->load('items');
        });
    }

    public function submitRequest(PurchaseRequest $request): PurchaseRequest
    {
        return DB::transaction(function () use ($request): PurchaseRequest {
            $locked = PurchaseRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, PurchaseRequestStatus::Submitted);

            if ($locked->items()->count() === 0) {
                throw new InvalidArgumentException('A purchase request needs at least one line before submission.');
            }

            $locked->submitted_at = now();
            $locked->save();

            $request->refresh();

            return $locked->load('items');
        });
    }

    public function approveRequest(PurchaseRequest $request, User $by): PurchaseRequest
    {
        $this->authorize($by, 'approve-purchase-request');

        return DB::transaction(function () use ($request, $by): PurchaseRequest {
            $locked = PurchaseRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, PurchaseRequestStatus::Approved);

            $locked->approved_by = $by->getKey();
            $locked->approved_at = now();
            $locked->save();

            $request->refresh();

            return $locked->load('items');
        });
    }

    public function rejectRequest(PurchaseRequest $request, User $by, string $reason): PurchaseRequest
    {
        $this->authorize($by, 'approve-purchase-request');
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($request, $by, $reason): PurchaseRequest {
            $locked = PurchaseRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, PurchaseRequestStatus::Rejected);

            $locked->approved_by = $by->getKey();
            $locked->approved_at = now();
            $this->appendNote($locked, "Rejected: {$reason}");
            $locked->save();

            $request->refresh();

            return $locked->load('items');
        });
    }

    // Purchase orders
    public function createOrder(
        Supplier $supplier, Warehouse $warehouse, array $lines, User $by, ?PurchaseRequest $fromRequest = null,
    ): PurchaseOrder {
        return DB::transaction(function () use ($supplier, $warehouse, $lines, $by, $fromRequest): PurchaseOrder {
            if ($fromRequest !== null) {
                $request = PurchaseRequest::query()->whereKey($fromRequest->getKey())->lockForUpdate()->firstOrFail();
                $this->transition($request, PurchaseRequestStatus::Converted);
                $order = $this->buildOrder($supplier, $warehouse, $lines, $by, $request);
                $request->save();

                return $order;
            }

            return $this->buildOrder($supplier, $warehouse, $lines, $by, null);
        });
    }

    public function createOrdersFromRequest(PurchaseRequest $request, User $by): Collection
    {
        return DB::transaction(function () use ($request, $by): Collection {
            $locked = PurchaseRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, PurchaseRequestStatus::Converted);

            $items = $locked->items()->orderBy('suggested_supplier_id')->orderBy('product_variant_id')->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException('The purchase request has no lines to convert.');
            }

            $groups = [];

            foreach ($items as $item) {
                if ($item->suggested_supplier_id === null) {
                    throw new InvalidArgumentException(
                        "Purchase request line {$item->getKey()} has no suggested supplier, so it cannot become a purchase order."
                    );
                }

                $groups[$item->suggested_supplier_id][] = [
                    'variant' => $item->product_variant_id,
                    'quantity' => $item->quantity,
                ];
            }

            $warehouse = Warehouse::query()->findOrFail($locked->warehouse_id);
            $orders = new Collection;

            foreach ($groups as $supplierId => $lines) {
                $supplier = Supplier::query()->findOrFail($supplierId);
                $orders->push($this->buildOrder($supplier, $warehouse, $lines, $by, $locked));
            }

            $locked->save();

            return $orders;
        });
    }

    public function recalculateTotals(PurchaseOrder $order): PurchaseOrder
    {
        return DB::transaction(function () use ($order): PurchaseOrder {
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $items = $locked->items()->orderBy('id')->get();

            $subtotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;

            foreach ($items as $item) {
                $net = round(($item->quantity_ordered * (float) $item->unit_cost) - (float) $item->discount, 2);
                $item->line_total = $net;
                $item->save();

                $subtotal += $net;
                $discountTotal += (float) $item->discount;
                $taxTotal += round($net * ((float) $item->tax_rate / 100), 2);
            }

            $locked->subtotal = round($subtotal, 2);
            $locked->discount_total = round($discountTotal, 2);
            $locked->tax_total = round($taxTotal, 2);
            $locked->total = round($subtotal + $taxTotal, 2);
            $locked->save();

            $order->refresh();

            return $locked->load('items');
        });
    }

    public function submitForApproval(PurchaseOrder $order): PurchaseOrder
    {
        return DB::transaction(function () use ($order): PurchaseOrder {
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== PurchaseOrderStatus::Draft) {
                throw InvalidStatusTransitionException::for($locked, $locked->status, PurchaseOrderStatus::PendingApproval);
            }

            $creator = User::query()->find($locked->created_by);

            if ($creator !== null && $this->withinApprovalLimit($creator, (float) $locked->total)) {
                $locked->status = PurchaseOrderStatus::Approved;
                $locked->approved_by = $creator->getKey();
                $locked->approved_at = now();
                $locked->save();
            } else {
                $locked->status = PurchaseOrderStatus::PendingApproval;
                $locked->save();
            }

            $order->refresh();

            return $locked->load('items');
        });
    }

    public function approveOrder(PurchaseOrder $order, User $by): PurchaseOrder
    {
        $this->authorize($by, 'approve-purchase-order');

        return DB::transaction(function () use ($order, $by): PurchaseOrder {
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo(PurchaseOrderStatus::Approved)) {
                throw InvalidStatusTransitionException::for($locked, $locked->status, PurchaseOrderStatus::Approved);
            }

            if (! $this->withinApprovalLimit($by, (float) $locked->total)) {
                throw new AuthorizationException(
                    "Purchase order {$locked->number} exceeds your approval limit."
                );
            }

            $locked->status = PurchaseOrderStatus::Approved;
            $locked->approved_by = $by->getKey();
            $locked->approved_at = now();
            $locked->save();

            $order->refresh();

            return $locked->load('items');
        });
    }

    public function markSent(PurchaseOrder $order): PurchaseOrder
    {
        return DB::transaction(function () use ($order): PurchaseOrder {
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, PurchaseOrderStatus::Sent);
            $locked->save();

            $order->refresh();

            return $locked->load('items');
        });
    }

    public function cancel(PurchaseOrder $order, User $by, string $reason): PurchaseOrder
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($order, $reason): PurchaseOrder {
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->items()->where('quantity_received', '>', 0)->exists()) {
                throw new InvalidArgumentException('A purchase order cannot be cancelled after goods have been received.');
            }

            $this->transition($locked, PurchaseOrderStatus::Cancelled);
            $this->appendNote($locked, "Cancelled: {$reason}");
            $locked->save();

            $order->refresh();

            return $locked->load('items');
        });
    }

    public function close(PurchaseOrder $order, User $by, ?string $note = null): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $note): PurchaseOrder {
            $locked = PurchaseOrder::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $this->transition($locked, PurchaseOrderStatus::Closed);

            $pending = [];

            foreach ($locked->items()->orderBy('id')->get() as $item) {
                $remaining = max(0, $item->quantity_ordered - $item->quantity_received);

                if ($remaining === 0) {
                    continue;
                }

                $recordedShortage = (int) GoodsReceiptItem::query()
                    ->where('purchase_order_item_id', $item->getKey())
                    ->whereHas('receipt', fn ($query) => $query->where('status', 'posted'))
                    ->sum('quantity_short');

                if ($recordedShortage < $remaining) {
                    $pending[] = "variant {$item->product_variant_id} ({$remaining} units)";
                }
            }

            if ($pending !== []) {
                throw new InvalidArgumentException(
                    'Every remaining quantity needs a recorded outcome before closing: '.implode(', ', $pending).'.'
                );
            }

            $this->appendNote($locked, $note === null || trim($note) === '' ? 'Closed' : 'Closed: '.trim($note));
            $locked->save();

            $order->refresh();

            return $locked->load('items');
        });
    }

    public function quickPurchase(Supplier $supplier, Warehouse $warehouse, array $lines, User $by): GoodsReceipt
    {
        $this->authorize($by, 'quick-purchase');

        return DB::transaction(function () use ($supplier, $warehouse, $lines, $by): GoodsReceipt {
            $orderLines = [];
            $receiptLines = [];

            foreach ($lines as $line) {
                $received = (int) ($line['received'] ?? $line['quantity'] ?? 0);
                $accepted = (int) ($line['accepted'] ?? $received);
                $damaged = (int) ($line['damaged'] ?? 0);

                if ($received <= 0) {
                    throw new InvalidArgumentException('Each quick purchase line needs a positive quantity.');
                }

                if ($accepted + $damaged !== $received) {
                    throw new InvalidArgumentException('Received quantity must equal accepted plus damaged quantity.');
                }

                $orderLines[] = [
                    'variant' => $line['variant'] ?? null,
                    'quantity' => $received,
                    'unit_cost' => $line['unit_cost'] ?? null,
                    'discount' => $line['discount'] ?? 0,
                    'tax_rate' => $line['tax_rate'] ?? null,
                ];
                $receiptLines[] = ['accepted' => $accepted, 'damaged' => $damaged];
            }

            $order = $this->buildOrder($supplier, $warehouse, $orderLines, $by, null);
            $order->status = PurchaseOrderStatus::Approved;
            $order->approved_by = $by->getKey();
            $order->approved_at = now();
            $order->save();

            $receipt = $this->receiving->createFromOrder($order, $by);
            $orderItems = $order->items()->get()->keyBy('product_variant_id');

            foreach ($receipt->items as $index => $item) {
                $orderItem = $orderItems->get($item->product_variant_id);
                $line = $receiptLines[$index];

                $this->receiving->recordLine(
                    $receipt,
                    ProductVariant::withTrashed()->findOrFail($item->product_variant_id),
                    $item->quantity_received,
                    $line['accepted'],
                    $line['damaged'],
                    (float) $item->unit_cost,
                    $orderItem,
                );
            }

            $posted = $this->receiving->post($receipt, $by);

            $this->close($order, $by, 'Quick purchase');

            return $posted;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function buildOrder(
        Supplier $supplier, Warehouse $warehouse, array $lines, User $by, ?PurchaseRequest $fromRequest,
    ): PurchaseOrder {
        if ($lines === []) {
            throw new InvalidArgumentException('A purchase order needs at least one line.');
        }

        $order = PurchaseOrder::query()->create([
            'number' => $this->numbers->next('purchase_order'),
            'supplier_id' => $supplier->getKey(),
            'warehouse_id' => $warehouse->getKey(),
            'purchase_request_id' => $fromRequest?->getKey(),
            'status' => PurchaseOrderStatus::Draft,
            'order_date' => today(),
            'expected_date' => null,
            'payment_terms' => $supplier->payment_terms ?? PaymentTerms::Cash,
            'created_by' => $by->getKey(),
            'approved_by' => null,
            'approved_at' => null,
            'notes' => null,
        ]);

        $seen = [];

        foreach ($lines as $line) {
            $variant = $this->variantFromLine($line);

            if (isset($seen[$variant->getKey()])) {
                throw new InvalidArgumentException(
                    "Variant {$variant->getKey()} appears more than once in the purchase order."
                );
            }

            $seen[$variant->getKey()] = true;
            $quantity = (int) ($line['quantity'] ?? 0);

            if ($quantity <= 0) {
                throw new InvalidArgumentException('Each purchase order line needs a positive quantity.');
            }

            $unitCost = $this->resolveUnitCost($variant, $supplier, $line['unit_cost'] ?? null);
            $discount = (float) ($line['discount'] ?? 0);
            $taxRate = (float) ($line['tax_rate'] ?? $this->defaultTaxRate($variant));
            $lineTotal = round(($quantity * $unitCost) - $discount, 2);

            $order->items()->create([
                'product_variant_id' => $variant->getKey(),
                'quantity_ordered' => $quantity,
                'quantity_received' => 0,
                'quantity_accepted' => 0,
                'unit_cost' => $unitCost,
                'discount' => $discount,
                'tax_rate' => $taxRate,
                'line_total' => $lineTotal,
            ]);
        }

        return $this->recalculateTotals($order);
    }

    /**
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    private function requestLine(array $line): array
    {
        $variant = $this->variantFromLine($line);
        $quantity = (int) ($line['quantity'] ?? 0);

        if ($quantity <= 0) {
            throw new InvalidArgumentException('Each purchase request line needs a positive quantity.');
        }

        $supplier = $line['suggested_supplier'] ?? null;

        return [
            'product_variant_id' => $variant->getKey(),
            'quantity' => $quantity,
            'suggested_supplier_id' => $supplier instanceof Supplier
                ? $supplier->getKey()
                : ($supplier === null ? null : (int) $supplier),
            'note' => $line['note'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function variantFromLine(array $line): ProductVariant
    {
        $variant = $line['variant'] ?? null;

        if ($variant instanceof ProductVariant) {
            return $variant;
        }

        $id = (int) $variant;

        if ($id <= 0) {
            throw new InvalidArgumentException('Each line needs a valid variant.');
        }

        return ProductVariant::withTrashed()->findOrFail($id);
    }

    private function resolveUnitCost(ProductVariant $variant, Supplier $supplier, mixed $given): float
    {
        if ($given !== null && $given !== '') {
            $cost = (float) $given;

            if ($cost < 0) {
                throw new InvalidArgumentException('A unit cost cannot be negative.');
            }

            return $cost;
        }

        $supplierCost = DB::table('product_supplier')
            ->where('product_id', $variant->product_id)
            ->where('supplier_id', $supplier->getKey())
            ->value('last_cost');

        if ($supplierCost !== null) {
            return round((float) $supplierCost, 4);
        }

        return round((float) ($variant->last_purchase_cost ?? $variant->average_cost ?? 0), 4);
    }

    private function defaultTaxRate(ProductVariant $variant): float
    {
        $taxRate = ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('product_variants.id', $variant->getKey())
            ->value('products.tax_rate');

        return (float) ($taxRate ?? 0);
    }

    private function transition(Model $model, \BackedEnum $to): void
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

    private function withinApprovalLimit(User $user, float $total): bool
    {
        $limit = $this->approvalLimit($user);

        return $limit === null || $total <= $limit;
    }

    private function approvalLimit(User $user): ?float
    {
        if ($user->hasAnyRole(['super-admin', 'owner', 'admin'])) {
            return null;
        }

        foreach (['purchasing-manager', 'purchaser'] as $role) {
            if ($user->hasRole($role)) {
                $limit = config('erp.purchase_approval_limits.'.$role);

                return $limit === null ? null : (float) $limit;
            }
        }

        return 0.0;
    }

    private function appendNote(Model $model, string $note): void
    {
        $existing = trim((string) $model->notes);
        $model->notes = $existing === '' ? $note : $existing."\n".$note;
    }
}
