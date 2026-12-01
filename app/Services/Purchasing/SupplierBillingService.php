<?php

namespace App\Services\Purchasing;

use App\Enums\GoodsReceiptStatus;
use App\Enums\MatchStatus;
use App\Enums\PaymentTerms;
use App\Enums\PurchaseExpenseType;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierReturnStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Exceptions\MatchingVarianceException;
use App\Models\CostAdjustment;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PaymentMethod;
use App\Models\ProductVariant;
use App\Models\PurchaseExpense;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentAllocation;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Services\Core\DocumentNumberService;
use App\Services\Inventory\CostingService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SupplierBillingService
{
    public function __construct(
        private CostingService $costing,
        private DocumentNumberService $numbers,
    ) {}

    /**
     * @param  array<string, mixed>  $header
     * @param  array<int, array<string, mixed>>  $lines
     */
    public function createInvoice(Supplier $supplier, string $supplierInvoiceNumber, array $header, array $lines, User $by): SupplierInvoice
    {
        $supplierInvoiceNumber = trim($supplierInvoiceNumber);

        if ($supplierInvoiceNumber === '') {
            throw new InvalidArgumentException('The supplier invoice number is required.');
        }

        if ($lines === []) {
            throw new InvalidArgumentException('A supplier invoice needs at least one line.');
        }

        return DB::transaction(function () use ($supplier, $supplierInvoiceNumber, $header, $lines): SupplierInvoice {
            if (SupplierInvoice::query()
                ->where('supplier_id', $supplier->getKey())
                ->where('supplier_invoice_number', $supplierInvoiceNumber)
                ->exists()) {
                throw new InvalidArgumentException(
                    "Invoice {$supplierInvoiceNumber} already exists for this supplier."
                );
            }

            $purchaseOrderId = $header['purchase_order_id'] ?? null;

            if ($purchaseOrderId !== null && (int) $purchaseOrderId <= 0) {
                throw new InvalidArgumentException('The purchase order id is not valid.');
            }

            $invoice = SupplierInvoice::query()->create([
                'number' => $this->numbers->next('supplier_invoice'),
                'supplier_invoice_number' => $supplierInvoiceNumber,
                'supplier_id' => $supplier->getKey(),
                'purchase_order_id' => $purchaseOrderId,
                'status' => SupplierInvoiceStatus::Draft,
                'match_status' => MatchStatus::Pending,
                'invoice_date' => $header['invoice_date'] ?? today(),
                'due_date' => $header['due_date'] ?? $this->defaultDueDate($supplier),
                'subtotal' => 0,
                'discount_total' => 0,
                'tax_total' => 0,
                'total' => 0,
                'paid_total' => 0,
                'variance_amount' => 0,
                'approved_by' => null,
                'approved_at' => null,
                'notes' => $header['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $invoice->items()->create($this->invoiceItemAttributes($line));
            }

            $this->recalculateTotals($invoice);

            return $invoice->load('items');
        });
    }

    /**
     * Build an invoice from posted goods receipts, using accepted (sellable) quantities.
     *
     * @param  array<int, int>  $receiptIds
     */
    public function createFromReceipts(Supplier $supplier, array $receiptIds, string $supplierInvoiceNumber, User $by): SupplierInvoice
    {
        $ids = array_values(array_unique(array_map('intval', $receiptIds)));

        if ($ids === []) {
            throw new InvalidArgumentException('At least one goods receipt is required to create an invoice.');
        }

        return DB::transaction(function () use ($supplier, $ids, $supplierInvoiceNumber, $by): SupplierInvoice {
            $receipts = GoodsReceipt::query()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get();

            if ($receipts->count() !== count($ids)) {
                throw new InvalidArgumentException('One or more goods receipts could not be found.');
            }

            foreach ($receipts as $receipt) {
                if ((int) $receipt->supplier_id !== (int) $supplier->getKey()) {
                    throw new InvalidArgumentException('A goods receipt belongs to another supplier.');
                }

                if ($receipt->status !== GoodsReceiptStatus::Posted) {
                    throw new InvalidArgumentException("Goods receipt {$receipt->number} is not posted.");
                }
            }

            $receiptItems = GoodsReceiptItem::query()
                ->whereIn('goods_receipt_id', $receipts->pluck('id'))
                ->orderBy('id')
                ->get();

            if ($receiptItems->isEmpty()) {
                throw new InvalidArgumentException('The selected goods receipts have no lines.');
            }

            $alreadyInvoiced = SupplierInvoiceItem::query()
                ->whereIn('goods_receipt_item_id', $receiptItems->pluck('id'))
                ->exists();

            if ($alreadyInvoiced) {
                throw new InvalidArgumentException('One or more receipt lines have already been invoiced.');
            }

            $orderItemIds = $receiptItems->pluck('purchase_order_item_id')->filter()->unique()->all();
            $orderItems = $orderItemIds === []
                ? collect()
                : PurchaseOrderItem::query()->whereIn('id', $orderItemIds)->get()->keyBy('id');

            $lines = [];

            foreach ($receiptItems as $receiptItem) {
                if ((int) $receiptItem->quantity_accepted <= 0) {
                    continue;
                }

                $orderItem = $orderItems->get($receiptItem->purchase_order_item_id);

                $lines[] = [
                    'variant' => $receiptItem->product_variant_id,
                    'quantity' => $receiptItem->quantity_accepted,
                    'unit_cost' => $receiptItem->unit_cost,
                    'discount' => 0,
                    'tax_rate' => $orderItem === null ? 0 : $orderItem->tax_rate,
                    'goods_receipt_item_id' => $receiptItem->getKey(),
                    'purchase_order_item_id' => $receiptItem->purchase_order_item_id,
                ];
            }

            if ($lines === []) {
                throw new InvalidArgumentException('The selected goods receipts have no accepted quantities to invoice.');
            }

            $orderIds = $receipts->pluck('purchase_order_id')->filter()->unique();

            return $this->createInvoice($supplier, $supplierInvoiceNumber, [
                'purchase_order_id' => $orderIds->count() === 1 ? (int) $orderIds->first() : null,
                'invoice_date' => today(),
                'due_date' => $this->defaultDueDate($supplier),
            ], $lines, $by);
        });
    }

    /**
     * Three-way match: PO price/quantity vs accepted receipt quantity/cost vs invoice quantity/cost.
     */
    public function runMatch(SupplierInvoice $invoice): SupplierInvoice
    {
        return DB::transaction(function () use ($invoice): SupplierInvoice {
            $locked = SupplierInvoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [SupplierInvoiceStatus::Draft, SupplierInvoiceStatus::Matching], true)) {
                throw new InvalidArgumentException('Only a draft or matching invoice can be matched.');
            }

            $this->applyMatch($locked);

            $invoice->refresh();

            return $locked->load('items');
        });
    }

    public function approve(SupplierInvoice $invoice, User $by, ?string $varianceReason = null): SupplierInvoice
    {
        return DB::transaction(function () use ($invoice, $by, $varianceReason): SupplierInvoice {
            $locked = SupplierInvoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [SupplierInvoiceStatus::Draft, SupplierInvoiceStatus::Matching], true)) {
                throw new InvalidArgumentException('Only a draft or matching invoice can be approved.');
            }

            if ($locked->status === SupplierInvoiceStatus::Draft || $locked->match_status === MatchStatus::Pending) {
                $this->applyMatch($locked);
            }

            $reason = $varianceReason === null ? null : trim($varianceReason);
            $withVariance = $locked->match_status === MatchStatus::Variance;

            if ($withVariance) {
                if ($reason === null || $reason === '') {
                    throw new InvalidArgumentException('A reason is required when approving an invoice with a variance.');
                }

                if (Gate::forUser($by)->denies('approve-invoice-variance')) {
                    throw new MatchingVarianceException(
                        "Invoice {$locked->number} has a variance beyond tolerance and needs manager approval."
                    );
                }
            }

            $target = $withVariance
                ? SupplierInvoiceStatus::ApprovedWithVariance
                : SupplierInvoiceStatus::Approved;

            if (! $locked->status->canTransitionTo($target)) {
                throw InvalidStatusTransitionException::for($locked, $locked->status, $target);
            }

            $locked->status = $target;
            $locked->approved_by = $by->getKey();
            $locked->approved_at = now();

            if ($reason !== null && $reason !== '') {
                $this->appendNote($locked, 'Variance: '.$reason);
            }

            $locked->save();

            $this->createCostAdjustments($locked, $by);
            $this->refreshSupplierBalance(Supplier::query()->findOrFail($locked->supplier_id));

            $invoice->refresh();

            return $locked->load('items');
        });
    }

    public function cancel(SupplierInvoice $invoice, User $by, string $reason): SupplierInvoice
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($invoice, $reason): SupplierInvoice {
            $locked = SupplierInvoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [SupplierInvoiceStatus::Draft, SupplierInvoiceStatus::Matching], true)) {
                throw new InvalidArgumentException('Only a draft or matching invoice can be cancelled.');
            }

            $this->transition($locked, SupplierInvoiceStatus::Cancelled);
            $this->appendNote($locked, 'Cancelled: '.$reason);
            $locked->save();

            $this->refreshSupplierBalance(Supplier::query()->findOrFail($locked->supplier_id));

            $invoice->refresh();

            return $locked->load('items');
        });
    }

    /**
     * Post the difference between the invoiced unit cost and the receipt cost as
     * a separate dated CostAdjustment. Old sales are never edited.
     *
     * @return Collection<int, CostAdjustment>
     */
    public function applyLateCostAdjustment(SupplierInvoice $invoice, User $by): Collection
    {
        return DB::transaction(function () use ($invoice, $by): Collection {
            $locked = SupplierInvoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === SupplierInvoiceStatus::Cancelled) {
                throw new InvalidArgumentException('A cancelled invoice cannot be adjusted.');
            }

            $adjustments = $this->createCostAdjustments($locked, $by);

            if ($adjustments->isNotEmpty()) {
                $this->refreshSupplierBalance(Supplier::query()->findOrFail($locked->supplier_id));
            }

            return $adjustments;
        });
    }

    public function addExpense(PurchaseExpenseType $type, float $amount, User $by, ?GoodsReceipt $receipt = null, ?SupplierInvoice $invoice = null, ?Supplier $supplier = null): PurchaseExpense
    {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw new InvalidArgumentException('A purchase expense must have a positive amount.');
        }

        $supplierId = $supplier?->getKey() ?? $invoice?->supplier_id ?? $receipt?->supplier_id;

        if ($supplierId === null) {
            throw new InvalidArgumentException('A purchase expense needs a supplier, receipt or invoice.');
        }

        return DB::transaction(fn (): PurchaseExpense => PurchaseExpense::query()->create([
            'supplier_id' => $supplierId,
            'goods_receipt_id' => $receipt?->getKey(),
            'supplier_invoice_id' => $invoice?->getKey(),
            'type' => $type,
            'amount' => $amount,
            'expense_date' => today(),
            'is_allocated' => false,
            'created_by' => $by->getKey(),
            'notes' => null,
        ]));
    }

    public function recordPayment(Supplier $supplier, PaymentMethod $method, float $amount, User $by, ?string $reference = null): SupplierPayment
    {
        $this->assertSupplierPaymentsEnabled();

        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw new InvalidArgumentException('A supplier payment must have a positive amount.');
        }

        return DB::transaction(function () use ($supplier, $method, $amount, $by, $reference): SupplierPayment {
            $payment = SupplierPayment::query()->create([
                'number' => $this->numbers->next('supplier_payment'),
                'supplier_id' => $supplier->getKey(),
                'payment_method_id' => $method->getKey(),
                'amount' => $amount,
                'paid_at' => today(),
                'reference' => $reference,
                'created_by' => $by->getKey(),
                'notes' => null,
            ]);

            $this->refreshSupplierBalance(Supplier::query()->findOrFail($supplier->getKey()));

            return $payment;
        });
    }

    /**
     * @param  array<int, float|int|string>  $allocations  invoice id => amount
     */
    public function allocatePayment(SupplierPayment $payment, array $allocations): SupplierPayment
    {
        $this->assertSupplierPaymentsEnabled();

        if ($allocations === []) {
            throw new InvalidArgumentException('At least one allocation is required.');
        }

        return DB::transaction(function () use ($payment, $allocations): SupplierPayment {
            $locked = SupplierPayment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            $alreadyAllocated = (float) SupplierPaymentAllocation::query()
                ->where('supplier_payment_id', $locked->getKey())
                ->sum('amount');

            $unallocated = round((float) $locked->amount - $alreadyAllocated, 2);
            $requested = 0.0;

            foreach ($allocations as $invoiceId => $amount) {
                $amount = round((float) $amount, 2);

                if ((int) $invoiceId <= 0) {
                    throw new InvalidArgumentException('An allocation needs a valid invoice id.');
                }

                if ($amount <= 0) {
                    throw new InvalidArgumentException('An allocation must have a positive amount.');
                }

                $requested = round($requested + $amount, 2);
            }

            if ($requested > $unallocated + 0.0001) {
                throw new InvalidArgumentException(
                    "Allocations ({$requested}) exceed the payment's unallocated amount ({$unallocated})."
                );
            }

            foreach ($allocations as $invoiceId => $amount) {
                $amount = round((float) $amount, 2);
                $invoice = SupplierInvoice::query()->whereKey((int) $invoiceId)->lockForUpdate()->firstOrFail();

                if ((int) $invoice->supplier_id !== (int) $locked->supplier_id) {
                    throw new InvalidArgumentException('An allocation refers to an invoice from another supplier.');
                }

                if (! in_array($invoice->status, [
                    SupplierInvoiceStatus::Approved,
                    SupplierInvoiceStatus::ApprovedWithVariance,
                    SupplierInvoiceStatus::PartiallyPaid,
                ], true)) {
                    throw new InvalidArgumentException("Invoice {$invoice->number} is not open for payment.");
                }

                $outstanding = round((float) $invoice->total - (float) $invoice->paid_total, 2);

                if ($amount > $outstanding + 0.0001) {
                    throw new InvalidArgumentException(
                        "Allocation ({$amount}) exceeds invoice {$invoice->number} outstanding amount ({$outstanding})."
                    );
                }

                $allocation = SupplierPaymentAllocation::query()->firstOrNew([
                    'supplier_payment_id' => $locked->getKey(),
                    'supplier_invoice_id' => $invoice->getKey(),
                ]);

                $allocation->amount = round((float) ($allocation->amount ?? 0) + $amount, 2);
                $allocation->save();

                $invoice->paid_total = round((float) $invoice->paid_total + $amount, 2);
                $target = $invoice->paid_total + 0.0001 >= (float) $invoice->total
                    ? SupplierInvoiceStatus::Paid
                    : SupplierInvoiceStatus::PartiallyPaid;

                if ($invoice->status !== $target) {
                    if (! $invoice->status->canTransitionTo($target)) {
                        throw InvalidStatusTransitionException::for($invoice, $invoice->status, $target);
                    }

                    $invoice->status = $target;
                }

                $invoice->save();
            }

            $this->refreshSupplierBalance(Supplier::query()->findOrFail($locked->supplier_id));

            $payment->refresh();

            return $locked->load('allocations');
        });
    }

    /**
     * Payable balance = approved invoices - payments - settled supplier returns.
     */
    public function refreshSupplierBalance(Supplier $supplier): Supplier
    {
        return DB::transaction(function () use ($supplier): Supplier {
            $locked = Supplier::query()->whereKey($supplier->getKey())->lockForUpdate()->firstOrFail();

            $invoiceTotal = (float) SupplierInvoice::query()
                ->where('supplier_id', $locked->getKey())
                ->whereIn('status', [
                    SupplierInvoiceStatus::Approved,
                    SupplierInvoiceStatus::ApprovedWithVariance,
                    SupplierInvoiceStatus::PartiallyPaid,
                    SupplierInvoiceStatus::Paid,
                ])
                ->sum('total');

            $payments = (float) SupplierPayment::query()
                ->where('supplier_id', $locked->getKey())
                ->sum('amount');

            $returns = (float) SupplierReturn::query()
                ->where('supplier_id', $locked->getKey())
                ->where('status', SupplierReturnStatus::Settled)
                ->get(['credit_amount', 'total_value'])
                ->sum(fn (SupplierReturn $return): float => (float) ($return->credit_amount ?? $return->total_value));

            $locked->balance = round($invoiceTotal - $payments - $returns, 2);
            $locked->save();

            $supplier->refresh();

            return $locked;
        });
    }

    /**
     * @return array{buckets: array<string, float>, total: float, invoices: array<int, array<string, mixed>>}
     */
    public function agingReport(?Supplier $supplier = null): array
    {
        $invoices = SupplierInvoice::query()
            ->whereIn('status', [
                SupplierInvoiceStatus::Approved,
                SupplierInvoiceStatus::ApprovedWithVariance,
                SupplierInvoiceStatus::PartiallyPaid,
            ])
            ->when($supplier !== null, fn ($query) => $query->where('supplier_id', $supplier->getKey()))
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $buckets = ['0-30' => 0.0, '31-60' => 0.0, '61-90' => 0.0, '90+' => 0.0];
        $rows = [];

        foreach ($invoices as $invoice) {
            $outstanding = round((float) $invoice->total - (float) $invoice->paid_total, 2);

            if ($outstanding <= 0) {
                continue;
            }

            $bucket = $this->agingBucket($invoice->due_date);
            $buckets[$bucket] = round($buckets[$bucket] + $outstanding, 2);

            $rows[] = [
                'invoice_id' => $invoice->getKey(),
                'number' => $invoice->number,
                'supplier_id' => $invoice->supplier_id,
                'due_date' => $invoice->due_date,
                'outstanding' => $outstanding,
                'bucket' => $bucket,
            ];
        }

        return [
            'buckets' => $buckets,
            '0-30' => $buckets['0-30'],
            '31-60' => $buckets['31-60'],
            '61-90' => $buckets['61-90'],
            '90+' => $buckets['90+'],
            'total' => round(array_sum($buckets), 2),
            'invoices' => $rows,
        ];
    }

    private function applyMatch(SupplierInvoice $invoice): void
    {
        $items = $invoice->items()->orderBy('id')->get();

        if ($items->isEmpty()) {
            throw new InvalidArgumentException('A supplier invoice needs at least one line before matching.');
        }

        $receiptItems = GoodsReceiptItem::query()
            ->whereIn('id', $items->pluck('goods_receipt_item_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        $orderItems = PurchaseOrderItem::query()
            ->whereIn('id', $items->pluck('purchase_order_item_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        $tolerance = (float) config('erp.invoice_match_tolerance', 0.01);
        $totalVariance = 0.0;
        $beyondTolerance = false;

        foreach ($items as $item) {
            $expectedQuantity = (int) $item->quantity;
            $expectedUnitCost = (float) $item->unit_cost;
            $receiptItem = $receiptItems->get($item->goods_receipt_item_id);

            if ($receiptItem !== null) {
                $expectedQuantity = (int) $receiptItem->quantity_accepted;
                $expectedUnitCost = (float) $receiptItem->unit_cost;
            } else {
                $orderItem = $orderItems->get($item->purchase_order_item_id);

                if ($orderItem !== null) {
                    $expectedQuantity = (int) $orderItem->quantity_accepted;
                    $expectedUnitCost = (float) $orderItem->unit_cost;
                }
            }

            $invoiceValue = round(
                ((int) $item->quantity * (float) $item->unit_cost) - (float) $item->discount,
                2,
            );
            $expectedValue = round($expectedQuantity * $expectedUnitCost, 2);
            $variance = round($invoiceValue - $expectedValue, 2);
            $totalVariance += abs($variance);

            $denominator = max(abs($invoiceValue), abs($expectedValue));
            $ratio = $denominator > 0 ? abs($variance) / $denominator : 0.0;

            if ($ratio > $tolerance + 0.000000001) {
                $beyondTolerance = true;
            }

            $item->variance_note = abs($variance) < 0.005
                ? null
                : "Invoice {$invoiceValue} vs expected {$expectedValue} (difference {$variance}).";
            $item->save();
        }

        $invoice->variance_amount = round($totalVariance, 2);
        $invoice->match_status = $beyondTolerance ? MatchStatus::Variance : MatchStatus::Matched;

        if ($invoice->status === SupplierInvoiceStatus::Draft) {
            $this->transition($invoice, SupplierInvoiceStatus::Matching);
        }

        $invoice->save();
    }

    /**
     * @return Collection<int, CostAdjustment>
     */
    private function createCostAdjustments(SupplierInvoice $invoice, User $by): Collection
    {
        $items = $invoice->items()->orderBy('id')->get();

        $receiptItems = GoodsReceiptItem::query()
            ->whereIn('id', $items->pluck('goods_receipt_item_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        $adjustments = new Collection;

        foreach ($items->groupBy('product_variant_id') as $variantId => $variantItems) {
            $linkedItems = $variantItems->filter(
                fn (SupplierInvoiceItem $item): bool => $receiptItems->has($item->goods_receipt_item_id),
            );

            if ($linkedItems->isEmpty()) {
                continue;
            }

            $alreadyAdjusted = CostAdjustment::query()
                ->where('supplier_invoice_id', $invoice->getKey())
                ->where('product_variant_id', $variantId)
                ->exists();

            if ($alreadyAdjusted) {
                continue;
            }

            $quantity = 0;
            $invoiceValue = 0.0;
            $receiptValue = 0.0;
            $receiptId = null;

            foreach ($linkedItems as $item) {
                $receiptItem = $receiptItems->get($item->goods_receipt_item_id);
                $lineQuantity = (int) $item->quantity;

                $quantity += $lineQuantity;
                $invoiceValue += $lineQuantity * (float) $item->unit_cost;
                $receiptValue += $lineQuantity * (float) $receiptItem->unit_cost;
                $receiptId ??= $receiptItem->goods_receipt_id;
            }

            if ($quantity <= 0) {
                continue;
            }

            $invoiceUnitCost = round($invoiceValue / $quantity, 4);
            $receiptUnitCost = round($receiptValue / $quantity, 4);

            if (abs($invoiceUnitCost - $receiptUnitCost) < 0.00005) {
                continue;
            }

            $variant = ProductVariant::withTrashed()->find($variantId);

            if ($variant === null) {
                continue;
            }

            $adjustments->push($this->costing->adjust(
                $variant,
                $invoiceUnitCost,
                $quantity,
                "Supplier invoice {$invoice->number} cost difference",
                $invoice,
                $receiptId === null ? null : GoodsReceipt::query()->find($receiptId),
                $by,
            ));
        }

        return $adjustments;
    }

    /**
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    private function invoiceItemAttributes(array $line): array
    {
        $variant = $line['variant'] ?? null;

        if (! $variant instanceof ProductVariant) {
            $variantId = (int) $variant;

            if ($variantId <= 0) {
                throw new InvalidArgumentException('Each invoice line needs a valid variant.');
            }

            $variant = ProductVariant::withTrashed()->findOrFail($variantId);
        }

        $quantity = (int) ($line['quantity'] ?? 0);

        if ($quantity <= 0) {
            throw new InvalidArgumentException('Each invoice line needs a positive quantity.');
        }

        $unitCost = (float) ($line['unit_cost'] ?? 0);

        if ($unitCost < 0) {
            throw new InvalidArgumentException('The unit cost cannot be negative.');
        }

        $discount = (float) ($line['discount'] ?? 0);

        if ($discount < 0) {
            throw new InvalidArgumentException('The discount cannot be negative.');
        }

        $taxRate = (float) ($line['tax_rate'] ?? 0);

        if ($taxRate < 0) {
            throw new InvalidArgumentException('The tax rate cannot be negative.');
        }

        $lineTotal = round(($quantity * $unitCost) - $discount, 2);

        if ($lineTotal < 0) {
            throw new InvalidArgumentException('An invoice line discount cannot exceed its value.');
        }

        return [
            'goods_receipt_item_id' => $line['goods_receipt_item_id'] ?? null,
            'purchase_order_item_id' => $line['purchase_order_item_id'] ?? null,
            'product_variant_id' => $variant->getKey(),
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'discount' => $discount,
            'tax_rate' => $taxRate,
            'line_total' => $lineTotal,
            'variance_note' => $line['variance_note'] ?? null,
        ];
    }

    private function recalculateTotals(SupplierInvoice $invoice): void
    {
        $items = $invoice->items()->orderBy('id')->get();

        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;

        foreach ($items as $item) {
            $lineTotal = round(
                ((int) $item->quantity * (float) $item->unit_cost) - (float) $item->discount,
                2,
            );

            $item->line_total = $lineTotal;
            $item->save();

            $subtotal += $lineTotal;
            $discountTotal += (float) $item->discount;
            $taxTotal += round($lineTotal * ((float) $item->tax_rate / 100), 2);
        }

        $invoice->subtotal = round($subtotal, 2);
        $invoice->discount_total = round($discountTotal, 2);
        $invoice->tax_total = round($taxTotal, 2);
        $invoice->total = round($subtotal + $taxTotal, 2);
        $invoice->save();
    }

    private function defaultDueDate(Supplier $supplier): CarbonInterface
    {
        $days = $supplier->payment_terms === PaymentTerms::Credit
            ? max(0, (int) $supplier->credit_days)
            : 0;

        return today()->addDays($days);
    }

    private function agingBucket(?CarbonInterface $dueDate): string
    {
        if ($dueDate === null) {
            return '0-30';
        }

        $daysPastDue = max(
            0,
            (int) floor((today()->startOfDay()->timestamp - $dueDate->copy()->startOfDay()->timestamp) / 86400),
        );

        return match (true) {
            $daysPastDue <= 30 => '0-30',
            $daysPastDue <= 60 => '31-60',
            $daysPastDue <= 90 => '61-90',
            default => '90+',
        };
    }

    private function assertSupplierPaymentsEnabled(): void
    {
        if (! config('features.supplier_payments', false)) {
            throw new \LogicException(
                'Supplier payments are a phase 2 feature. Enable features.supplier_payments to use them.'
            );
        }
    }

    private function transition(Model $model, \BackedEnum $to): void
    {
        if (! $model->status->canTransitionTo($to)) {
            throw InvalidStatusTransitionException::for($model, $model->status, $to);
        }

        $model->status = $to;
    }

    private function appendNote(Model $model, string $note): void
    {
        $existing = trim((string) $model->notes);
        $model->notes = $existing === '' ? $note : $existing."\n".$note;
    }
}
