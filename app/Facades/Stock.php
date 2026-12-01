<?php

namespace App\Facades;

use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static int available(int|\App\Models\ProductVariant $variant, int|\App\Models\Warehouse $warehouse)
 * @method static int availableAtBranch(int|\App\Models\ProductVariant $variant, int|\App\Models\Branch $branch)
 * @method static int availableOnline(int|\App\Models\ProductVariant $variant)
 * @method static array<int, int> availableMany(array<int, int|string|\App\Models\ProductVariant> $variantIds, int|\App\Models\Warehouse $warehouse)
 * @method static array<int, int> availableAtBranchMany(array<int, int|string|\App\Models\ProductVariant> $variantIds, int|\App\Models\Branch $branch)
 * @method static array<int, int> availableOnlineMany(array<int, int|string|\App\Models\ProductVariant> $variantIds)
 * @method static \App\Models\StockMovement increase(\App\Models\ProductVariant $variant, \App\Models\Warehouse $warehouse, int $qty, \App\Enums\StockMovementType $type, ?\Illuminate\Database\Eloquent\Model $reference = null, ?float $unitCost = null, ?string $note = null)
 * @method static \App\Models\StockMovement decrease(\App\Models\ProductVariant $variant, \App\Models\Warehouse $warehouse, int $qty, \App\Enums\StockMovementType $type, ?\Illuminate\Database\Eloquent\Model $reference = null, ?float $unitCost = null, ?string $note = null, bool $allowNegative = false)
 * @method static \App\Models\StockMovement markDamaged(\App\Models\ProductVariant $variant, \App\Models\Warehouse $warehouse, int $qty, ?\Illuminate\Database\Eloquent\Model $reference = null, ?string $note = null)
 * @method static \App\Models\StockMovement adjustTo(\App\Models\ProductVariant $variant, \App\Models\Warehouse $warehouse, int $newOnHand, ?\Illuminate\Database\Eloquent\Model $reference, string $reason)
 * @method static void assertAvailable(\App\Models\Warehouse $warehouse, array $lines)
 * @method static \App\Models\StockReservation reserve(\App\Models\SaleItem $item, \App\Models\Warehouse $warehouse, int $qty, ?\DateTimeInterface $expiresAt = null)
 * @method static void release(\App\Models\StockReservation $reservation, \App\Enums\ReservationStatus $as = \App\Enums\ReservationStatus::Released)
 * @method static \App\Models\StockMovement fulfillReservation(\App\Models\StockReservation $reservation)
 * @method static int releaseExpired()
 *
 * @see StockService
 */
class Stock extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return StockService::class;
    }
}
