<?php

namespace App\Facades;

use App\Services\Purchasing\PurchasingService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\PurchaseRequest createRequest(\App\Models\Warehouse $warehouse, array $lines, \App\Models\User $by, ?string $notes = null)
 * @method static \App\Models\PurchaseRequest submitRequest(\App\Models\PurchaseRequest $request)
 * @method static \App\Models\PurchaseRequest approveRequest(\App\Models\PurchaseRequest $request, \App\Models\User $by)
 * @method static \App\Models\PurchaseRequest rejectRequest(\App\Models\PurchaseRequest $request, \App\Models\User $by, string $reason)
 * @method static \App\Models\PurchaseOrder createOrder(\App\Models\Supplier $supplier, \App\Models\Warehouse $warehouse, array $lines, \App\Models\User $by, ?\App\Models\PurchaseRequest $fromRequest = null)
 * @method static \Illuminate\Support\Collection createOrdersFromRequest(\App\Models\PurchaseRequest $request, \App\Models\User $by)
 * @method static \App\Models\PurchaseOrder recalculateTotals(\App\Models\PurchaseOrder $order)
 * @method static \App\Models\PurchaseOrder submitForApproval(\App\Models\PurchaseOrder $order)
 * @method static \App\Models\PurchaseOrder approveOrder(\App\Models\PurchaseOrder $order, \App\Models\User $by)
 * @method static \App\Models\PurchaseOrder markSent(\App\Models\PurchaseOrder $order)
 * @method static \App\Models\PurchaseOrder cancel(\App\Models\PurchaseOrder $order, \App\Models\User $by, string $reason)
 * @method static \App\Models\PurchaseOrder close(\App\Models\PurchaseOrder $order, \App\Models\User $by, ?string $note = null)
 * @method static \App\Models\GoodsReceipt quickPurchase(\App\Models\Supplier $supplier, \App\Models\Warehouse $warehouse, array $lines, \App\Models\User $by)
 *
 * @see PurchasingService
 */
class Purchasing extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PurchasingService::class;
    }
}
