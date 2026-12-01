<?php

namespace App\Facades;

use App\Services\Finance\CustomerCreditService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\CustomerReceivable charge(\App\Models\Customer $customer, \App\Models\Sale $sale, \App\Models\User $by)
 * @method static \App\Models\CustomerPayment createPayment(\App\Models\Customer $customer, \App\Models\PaymentMethod $method, float $amount, array $allocations, \App\Models\User $by, ?\App\Models\CashierShift $shift = null)
 * @method static \App\Models\CustomerReceivable writeOff(\App\Models\CustomerReceivable $receivable, \App\Models\User $by, string $reason)
 * @method static void assertWithinCreditLimit(\App\Models\Customer $customer, float $amount)
 * @method static void refreshBalance(\App\Models\Customer $customer)
 *
 * @see CustomerCreditService
 */
class CustomerCredit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CustomerCreditService::class;
    }
}
