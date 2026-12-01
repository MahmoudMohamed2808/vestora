<?php

namespace App\Facades;

use App\Services\Purchasing\ReceivingService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\GoodsReceipt createFromOrder(\App\Models\PurchaseOrder $order, \App\Models\User $by)
 * @method static \App\Models\GoodsReceipt createDirect(\App\Models\Supplier $supplier, \App\Models\Warehouse $warehouse, \App\Models\User $by)
 * @method static \App\Models\GoodsReceiptItem recordLine(\App\Models\GoodsReceipt $receipt, \App\Models\ProductVariant $variant, int $received, int $accepted, int $damaged, float $unitCost, ?\App\Models\PurchaseOrderItem $orderItem = null)
 * @method static \App\Models\GoodsReceipt post(\App\Models\GoodsReceipt $receipt, \App\Models\User $by)
 * @method static \App\Models\GoodsReceipt cancel(\App\Models\GoodsReceipt $receipt, \App\Models\User $by)
 *
 * @see ReceivingService
 */
class Receiving extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ReceivingService::class;
    }
}
