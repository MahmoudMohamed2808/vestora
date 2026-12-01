<?php

namespace App\Services\Sales;

use App\Models\Customer;
use App\Models\ProductVariant;
use App\Models\Register;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\Core\DocumentNumberService;
use App\Services\Finance\CustomerCreditService;
use App\Services\Inventory\CostingService;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\Gate;

class SalesService
{
    public function __construct(
        private StockService $stock,
        private CostingService $costing,
        private PricingService $pricing,
        private DocumentNumberService $numbers,
        private ShiftService $shifts,
        private CustomerCreditService $credit,
    ) {}

    public function start(Register $register, User $cashier, ?Customer $customer = null): Sale
    {
        throw new \LogicException('Not implemented');
    }

    public function addByBarcode(Sale $sale, string $barcode, int $qty = 1): SaleItem
    {
        throw new \LogicException('Not implemented');
    }

    public function addVariant(Sale $sale, ProductVariant $variant, int $qty = 1): SaleItem
    {
        throw new \LogicException('Not implemented');
    }

    public function updateQuantity(SaleItem $item, int $qty): SaleItem
    {
        throw new \LogicException('Not implemented');
    }

    public function removeItem(SaleItem $item): void
    {
        throw new \LogicException('Not implemented');
    }

    public function hold(Sale $sale): Sale
    {
        throw new \LogicException('Not implemented');
    }

    public function resume(Sale $sale): Sale
    {
        throw new \LogicException('Not implemented');
    }

    public function checkout(Sale $sale, array $payments, User $by): Sale
    {
        throw new \LogicException('Not implemented');
    }

    public function checkoutOnCredit(Sale $sale, User $by, ?string $overrideReason = null): Sale
    {
        throw new \LogicException('Not implemented');
    }

    public function cancel(Sale $sale, User $by, string $reason): Sale
    {
        Gate::forUser($by)->authorize('cancel', $sale);

        throw new \LogicException('Not implemented');
    }
}
