<?php

namespace App\Facades;

use App\Services\Purchasing\SupplierReturnService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\SupplierReturn create(\App\Models\Supplier $supplier, \App\Models\Warehouse $warehouse, array $lines, \App\Models\User $by, ?\App\Models\GoodsReceipt $receipt = null, ?string $reason = null)
 * @method static \App\Models\SupplierReturn approve(\App\Models\SupplierReturn $return, \App\Models\User $by)
 * @method static \App\Models\SupplierReturn ship(\App\Models\SupplierReturn $return, \App\Models\User $by)
 * @method static \App\Models\SupplierReturn settle(\App\Models\SupplierReturn $return, string $creditNoteNumber, float $creditAmount, \App\Models\User $by)
 * @method static \App\Models\SupplierReturn cancel(\App\Models\SupplierReturn $return, \App\Models\User $by)
 *
 * @see SupplierReturnService
 */
class SupplierReturns extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SupplierReturnService::class;
    }
}
