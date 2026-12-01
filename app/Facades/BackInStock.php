<?php

namespace App\Facades;

use App\Services\Storefront\BackInStockService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\BackInStockRequest request(\App\Models\ProductVariant $variant, ?\App\Models\Customer $customer = null, ?string $email = null, ?string $phone = null)
 * @method static \Illuminate\Support\Collection pending(\App\Models\ProductVariant $variant)
 * @method static \App\Models\BackInStockRequest markNotified(\App\Models\BackInStockRequest $request)
 * @method static int notifyFor(\App\Models\ProductVariant $variant)
 *
 * @see BackInStockService
 */
class BackInStock extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BackInStockService::class;
    }
}
