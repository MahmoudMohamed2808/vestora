<?php

namespace App\Facades;

use App\Services\Sales\SalesService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\Sale start(\App\Models\Register $register, \App\Models\User $cashier, ?\App\Models\Customer $customer = null)
 * @method static \App\Models\SaleItem addByBarcode(\App\Models\Sale $sale, string $barcode, int $qty = 1)
 * @method static \App\Models\SaleItem addVariant(\App\Models\Sale $sale, \App\Models\ProductVariant $variant, int $qty = 1)
 * @method static \App\Models\SaleItem updateQuantity(\App\Models\SaleItem $item, int $qty)
 * @method static void removeItem(\App\Models\SaleItem $item)
 * @method static \App\Models\Sale hold(\App\Models\Sale $sale)
 * @method static \App\Models\Sale resume(\App\Models\Sale $sale)
 * @method static \App\Models\Sale checkout(\App\Models\Sale $sale, array $payments, \App\Models\User $by)
 * @method static \App\Models\Sale checkoutOnCredit(\App\Models\Sale $sale, \App\Models\User $by, ?string $overrideReason = null)
 * @method static \App\Models\Sale cancel(\App\Models\Sale $sale, \App\Models\User $by, string $reason)
 *
 * @see SalesService
 */
class Sales extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SalesService::class;
    }
}
