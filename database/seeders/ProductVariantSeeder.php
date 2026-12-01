<?php

namespace Database\Seeders;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Seeder;

class ProductVariantSeeder extends Seeder
{
    /**
     * Seed color x size variants for every demo product.
     */
    public function run(): void
    {
        $products = Product::query()->orderBy('id')->get();
        $colors = Color::query()
            ->whereIn('name', ['Black', 'White', 'Navy', 'Beige', 'Red', 'Green', 'Blue', 'Grey'])
            ->orderBy('id')
            ->get()
            ->values();

        if ($colors->isEmpty()) {
            return;
        }

        foreach ($products as $index => $product) {
            $sizes = Size::query()
                ->where('size_group_id', $product->size_group_id)
                ->orderBy('sort_order')
                ->limit(5)
                ->get();

            if ($sizes->isEmpty()) {
                continue;
            }

            $productColors = [
                $colors[$index % $colors->count()],
                $colors[($index + 3) % $colors->count()],
            ];

            foreach ($productColors as $color) {
                foreach ($sizes as $size) {
                    $sku = substr(strtoupper($product->code.'-'.$color->id.'-'.$size->id), 0, 60);

                    ProductVariant::query()->firstOrCreate(
                        [
                            'product_id' => $product->id,
                            'color_id' => $color->id,
                            'size_id' => $size->id,
                        ],
                        [
                            'sku' => $sku,
                            'price' => null,
                            'average_cost' => round(((float) $product->default_price) * 0.55, 4),
                            'last_purchase_cost' => round(((float) $product->default_price) * 0.55, 4),
                            'reorder_level' => 5,
                            'is_active' => true,
                        ],
                    );
                }
            }
        }
    }
}
