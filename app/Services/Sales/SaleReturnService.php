<?php

namespace App\Services\Sales;

use App\Enums\RefundMethod;
use App\Enums\ReturnCondition;
use App\Enums\SaleReturnStatus;
use App\Enums\SaleReturnType;
use App\Exceptions\ReturnQuantityExceededException;
use App\Exceptions\ReturnWindowExpiredException;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Core\DocumentNumberService;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class SaleReturnService
{
    public function __construct(
        private StockService $stock,
        private SalesService $sales,
        private DocumentNumberService $numbers,
        private ShiftService $shifts,
    ) {}

    public function createReturn(Sale $sale, Warehouse $warehouse, array $lines, RefundMethod $refund, User $by, ?string $reasonCode = null): SaleReturn
    {
        throw new \LogicException('Not implemented');
    }

    public function createExchange(Sale $sale, Warehouse $warehouse, array $returnLines, array $newLines, User $by, array $payments = []): SaleReturn
    {
        throw new \LogicException('Not implemented');
    }

    /**
     * A customer-initiated return/exchange request. Creates a pending return for staff
     * to review; stock only moves when the request is approved.
     *
     * @param  array<int, array{sale_item_id: int, quantity: int, reason_code?: string}>  $lines
     */
    public function requestFromCustomer(
        Sale $sale,
        array $lines,
        RefundMethod $refund,
        User $by,
        ?string $reasonCode = null,
        ?string $notes = null,
    ): SaleReturn {
        $this->assertInsideReturnWindow($sale);

        if (! in_array($sale->status, [\App\Enums\SaleStatus::Completed, \App\Enums\SaleStatus::Shipped], true)) {
            throw new InvalidArgumentException(__('storefront.account.return_not_allowed'));
        }

        if ($lines === []) {
            throw new InvalidArgumentException(__('storefront.account.return_empty'));
        }

        return DB::transaction(function () use ($sale, $lines, $refund, $by, $reasonCode, $notes): SaleReturn {
            $sale->loadMissing('items');

            $warehouse = $this->warehouseFor($sale);

            $saleReturn = SaleReturn::query()->create([
                'number' => $this->numbers->next('sale_return', $sale->branch_id),
                'sale_id' => $sale->getKey(),
                'branch_id' => $sale->branch_id,
                'warehouse_id' => $warehouse->getKey(),
                'customer_id' => $sale->customer_id,
                'type' => SaleReturnType::Return,
                'status' => SaleReturnStatus::Pending,
                'refund_method' => $refund,
                'return_total' => 0,
                'refund_total' => 0,
                'exchange_difference' => 0,
                'reason_code' => $reasonCode,
                'created_by' => $by->getKey(),
                'notes' => $notes,
            ]);

            $total = 0.0;

            foreach ($lines as $line) {
                $item = $sale->items->firstWhere('id', (int) ($line['sale_item_id'] ?? 0));

                if ($item === null) {
                    throw new InvalidArgumentException(__('storefront.account.return_item_invalid'));
                }

                $quantity = (int) ($line['quantity'] ?? 0);

                if ($quantity <= 0) {
                    continue;
                }

                if ($quantity > $item->returnable_quantity) {
                    throw new ReturnQuantityExceededException(
                        __('storefront.account.return_quantity_exceeded', ['name' => $item->variant?->product?->name ?? '']),
                    );
                }

                $saleReturn->items()->create([
                    'sale_item_id' => $item->getKey(),
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $quantity,
                    'unit_price' => $item->unit_price,
                    'unit_cost' => $item->unit_cost,
                    'condition' => ReturnCondition::Resellable,
                    'restock' => false,
                    'reason_code' => $line['reason_code'] ?? $reasonCode,
                ]);

                $total += (float) $item->unit_price * $quantity;
            }

            $saleReturn->return_total = round($total, 2);
            $saleReturn->refund_total = $refund === RefundMethod::None ? 0 : round($total, 2);
            $saleReturn->save();

            return $saleReturn->fresh(['items']);
        });
    }

    public function approve(SaleReturn $return, User $by): SaleReturn
    {
        Gate::forUser($by)->authorize('approve', $return);

        throw new \LogicException('Not implemented');
    }

    public function reject(SaleReturn $return, User $by, string $reason): SaleReturn
    {
        throw new \LogicException('Not implemented');
    }

    /**
     * The return window runs from delivery (or confirmation when delivery was never recorded).
     */
    public function assertInsideReturnWindow(Sale $sale): void
    {
        $days = (int) config('erp.return_window_days', 14);
        $reference = $sale->completed_at ?? $sale->confirmed_at ?? $sale->created_at;

        if ($reference !== null && $reference->copy()->addDays($days)->isPast()) {
            throw new ReturnWindowExpiredException($days);
        }
    }

    public function insideReturnWindow(Sale $sale): bool
    {
        try {
            $this->assertInsideReturnWindow($sale);

            return true;
        } catch (ReturnWindowExpiredException) {
            return false;
        }
    }

    private function warehouseFor(Sale $sale): Warehouse
    {
        if ($sale->warehouse_id !== null) {
            $warehouse = Warehouse::query()->whereKey($sale->warehouse_id)->first();

            if ($warehouse !== null) {
                return $warehouse;
            }
        }

        $warehouse = Warehouse::query()
            ->where('is_active', true)
            ->where('is_sellable', true)
            ->whereHas('branch', fn ($query) => $query->where('is_online_fulfillment', true))
            ->orderBy('id')
            ->first();

        if ($warehouse === null) {
            throw new InvalidArgumentException(__('storefront.checkout.no_warehouse'));
        }

        return $warehouse;
    }
}
