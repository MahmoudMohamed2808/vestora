<?php

namespace App\Facades;

use App\Services\Inventory\StocktakeService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\Stocktake create(\App\Models\Warehouse $warehouse, \App\Enums\StocktakeType $type, \App\Models\User $by, ?\App\Models\Category $scope = null)
 * @method static \App\Models\Stocktake start(\App\Models\Stocktake $stocktake)
 * @method static \App\Models\StocktakeItem recordCount(\App\Models\Stocktake $stocktake, \App\Models\ProductVariant $variant, int $counted, \App\Models\User $by)
 * @method static \App\Models\StocktakeItem recordReason(\App\Models\Stocktake $stocktake, \App\Models\ProductVariant $variant, string $reason)
 * @method static \App\Models\Stocktake submitForReview(\App\Models\Stocktake $stocktake)
 * @method static \App\Models\Stocktake approve(\App\Models\Stocktake $stocktake, \App\Models\User $by)
 * @method static \App\Models\Stocktake cancel(\App\Models\Stocktake $stocktake, \App\Models\User $by)
 *
 * @see StocktakeService
 */
class Stocktakes extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return StocktakeService::class;
    }
}
