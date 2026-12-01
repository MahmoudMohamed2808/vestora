<?php

namespace App\Facades;

use App\Services\Inventory\CostingService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static float applyReceipt(\App\Models\ProductVariant $variant, int $acceptedQty, float $unitCost, ?\App\Models\Supplier $supplier = null)
 * @method static float currentCost(\App\Models\ProductVariant $variant)
 * @method static \App\Models\CostAdjustment adjust(\App\Models\ProductVariant $variant, float $newUnitCost, int $affectedQty, string $reason, ?\App\Models\SupplierInvoice $invoice = null, ?\App\Models\GoodsReceipt $receipt = null, ?\App\Models\User $by = null)
 * @method static float stockValue(?\App\Models\Warehouse $warehouse = null, ?\App\Models\Branch $branch = null)
 *
 * @see CostingService
 */
class Costing extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CostingService::class;
    }
}
