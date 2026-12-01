<?php

namespace App\Facades;

use App\Services\Sales\OrderService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\Sale place(\App\Models\Customer $customer, array $cart, \App\Models\CustomerAddress $address, \App\Models\PaymentMethod $method, ?string $couponCode = null)
 * @method static \App\Models\Sale confirm(\App\Models\Sale $order, ?\App\Models\User $by = null)
 * @method static \App\Models\Sale ship(\App\Models\Sale $order, \App\Models\User $by, ?string $courier = null, ?string $tracking = null)
 * @method static \App\Models\Sale markDelivered(\App\Models\Sale $order, \App\Models\User $by)
 * @method static \App\Models\Sale markDeliveryFailed(\App\Models\Sale $order, \App\Models\User $by, string $reason)
 * @method static \App\Models\Sale cancel(\App\Models\Sale $order, \App\Models\User $by, string $reason)
 * @method static \App\Models\Sale extendReservation(\App\Models\Sale $order, \DateTimeInterface $until)
 *
 * @see OrderService
 */
class Orders extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return OrderService::class;
    }
}
