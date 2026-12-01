<?php

namespace App\Facades;

use App\Services\Sales\PricingService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static float priceFor(\App\Models\ProductVariant $variant)
 * @method static ?\App\Models\TaxRate taxRateFor(\App\Models\ProductVariant $variant)
 * @method static float discountLimitFor(\App\Models\User $user)
 * @method static \App\Models\SaleItem applyLineDiscount(\App\Models\SaleItem $item, float $amount, \App\Models\User $by, ?\App\Models\User $approver = null)
 * @method static \App\Models\Sale applyCoupon(\App\Models\Sale $sale, string $code)
 * @method static \App\Models\Sale removeCoupon(\App\Models\Sale $sale)
 * @method static \App\Models\Sale calculateTotals(\App\Models\Sale $sale)
 *
 * @see PricingService
 */
class Pricing extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PricingService::class;
    }
}
