<?php

namespace App\Facades;

use App\Services\Catalog\CatalogService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\Product createProductWithVariants(array $data, array $colorIds, array $sizeIds, array $overrides = [])
 * @method static \App\Models\Product syncVariants(\App\Models\Product $product, array $colorIds, array $sizeIds)
 * @method static string generateSku(\App\Models\Product $product, \App\Models\Color $color, \App\Models\Size $size)
 * @method static \App\Models\ProductBarcode generateInternalBarcode(\App\Models\ProductVariant $variant)
 * @method static \App\Models\ProductBarcode addBarcode(\App\Models\ProductVariant $variant, string $code, \App\Enums\BarcodeType $type, ?\App\Models\Supplier $supplier = null)
 * @method static ?\App\Models\ProductVariant findByBarcode(string $code)
 * @method static void changePrice(\App\Models\Product|\App\Models\ProductVariant $target, float $price)
 * @method static array importFromSpreadsheet(string $path)
 *
 * @see CatalogService
 */
class Catalog extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CatalogService::class;
    }
}
