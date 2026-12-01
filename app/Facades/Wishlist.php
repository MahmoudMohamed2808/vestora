<?php

namespace App\Facades;

use App\Services\Storefront\WishlistService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\WishlistItem add(\App\Models\Customer $customer, \App\Models\ProductVariant $variant)
 * @method static void remove(\App\Models\Customer $customer, \App\Models\ProductVariant $variant)
 * @method static bool toggle(\App\Models\Customer $customer, \App\Models\ProductVariant $variant)
 * @method static \Illuminate\Support\Collection items(\App\Models\Customer $customer)
 *
 * @see WishlistService
 */
class Wishlist extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return WishlistService::class;
    }
}
