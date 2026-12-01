<?php

namespace App\Facades;

use App\Services\Sales\SaleReturnService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\SaleReturn createReturn(\App\Models\Sale $sale, \App\Models\Warehouse $warehouse, array $lines, \App\Enums\RefundMethod $refund, \App\Models\User $by, ?string $reasonCode = null)
 * @method static \App\Models\SaleReturn createExchange(\App\Models\Sale $sale, \App\Models\Warehouse $warehouse, array $returnLines, array $newLines, \App\Models\User $by, array $payments = [])
 * @method static \App\Models\SaleReturn requestFromCustomer(\App\Models\Sale $sale, array $lines, \App\Enums\RefundMethod $refund, \App\Models\User $by, ?string $reasonCode = null, ?string $notes = null)
 * @method static void assertInsideReturnWindow(\App\Models\Sale $sale)
 * @method static bool insideReturnWindow(\App\Models\Sale $sale)
 * @method static \App\Models\SaleReturn approve(\App\Models\SaleReturn $return, \App\Models\User $by)
 * @method static \App\Models\SaleReturn reject(\App\Models\SaleReturn $return, \App\Models\User $by, string $reason)
 *
 * @see SaleReturnService
 */
class SaleReturns extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SaleReturnService::class;
    }
}
