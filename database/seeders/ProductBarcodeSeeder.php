<?php

namespace Database\Seeders;

use App\Enums\BarcodeType;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class ProductBarcodeSeeder extends Seeder
{
    /**
     * Give every variant a primary internal barcode.
     */
    public function run(): void
    {
        $variants = ProductVariant::query()->doesntHave('primaryBarcode')->get();

        foreach ($variants as $variant) {
            ProductBarcode::query()->firstOrCreate(
                [
                    'product_variant_id' => $variant->id,
                    'is_primary' => true,
                ],
                [
                    'barcode' => (string) (2000000000000 + $variant->id),
                    'type' => BarcodeType::Internal,
                ],
            );
        }
    }
}
