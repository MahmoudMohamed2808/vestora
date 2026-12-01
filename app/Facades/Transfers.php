<?php

namespace App\Facades;

use App\Services\Inventory\TransferService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\StockTransfer create(\App\Models\Warehouse $from, \App\Models\Warehouse $to, array $lines, \App\Models\User $by, ?string $notes = null)
 * @method static \App\Models\StockTransfer updateDraft(\App\Models\StockTransfer $transfer, array $lines)
 * @method static \App\Models\StockTransfer approve(\App\Models\StockTransfer $transfer, \App\Models\User $by)
 * @method static \App\Models\StockTransfer send(\App\Models\StockTransfer $transfer, \App\Models\User $by, ?array $sentQuantities = null)
 * @method static \App\Models\StockTransfer receive(\App\Models\StockTransfer $transfer, array $received, \App\Models\User $by)
 * @method static \App\Models\StockTransfer cancel(\App\Models\StockTransfer $transfer, \App\Models\User $by, string $reason)
 *
 * @see TransferService
 */
class Transfers extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TransferService::class;
    }
}
