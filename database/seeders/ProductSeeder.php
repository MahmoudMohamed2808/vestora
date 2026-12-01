<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Seed the demo catalog: 40 products.
     */
    public function run(): void
    {
        $garments = [
            'men' => ['T-Shirt', 'Shirt', 'Jeans', 'Trousers', 'Jacket', 'Polo', 'Hoodie', 'Shorts', 'Sneakers', 'Sandals', 'Blazer', 'Sweater', 'Chinos', 'Coat'],
            'women' => ['Dress', 'Blouse', 'Top', 'Jeans', 'Skirt', 'Trousers', 'Jacket', 'Abaya', 'Sneakers', 'Sandals', 'Cardigan', 'Shirt'],
            'kids' => ['T-Shirt', 'Hoodie', 'Jeans', 'Shorts', 'Dress', 'Pyjamas', 'Sneakers', 'Sandals', 'Jacket', 'Leggings'],
        ];

        $adjectives = ['Classic', 'Slim', 'Relaxed', 'Cotton', 'Linen', 'Denim', 'Casual', 'Premium'];

        $categories = [
            'men' => ['men-shirts', 'men-trousers', 'men-shoes', 'men-outerwear'],
            'women' => ['women-dresses', 'women-tops', 'women-trousers', 'women-shoes'],
            'kids' => ['kids-boys', 'kids-girls', 'kids-shoes'],
        ];

        $brands = Brand::query()->orderBy('id')->get();
        $letterGroup = SizeGroup::query()->where('name', 'Letter')->firstOrFail();
        $kidsGroup = SizeGroup::query()->where('name', 'Kids')->firstOrFail();
        $shoesGroup = SizeGroup::query()->where('name', 'Shoes')->firstOrFail();

        for ($i = 0; $i < 40; $i++) {
            $gender = ['men', 'women', 'kids'][$i % 3];
            $garment = $garments[$gender][$i % count($garments[$gender])];
            $adjective = $adjectives[intdiv($i, 3) % count($adjectives)];
            $name = $adjective.' '.$garment;
            $code = 'PRD-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);

            $categorySlug = $categories[$gender][$i % count($categories[$gender])];
            $category = Category::query()->where('slug', $categorySlug)->firstOrFail();

            $sizeGroup = match (true) {
                $categorySlug === 'men-shoes', $categorySlug === 'women-shoes', $categorySlug === 'kids-shoes' => $shoesGroup,
                $gender === 'kids' => $kidsGroup,
                default => $letterGroup,
            };

            $price = 249 + ($i * 37);

            Product::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'slug' => Str::slug($name.' '.$code),
                    'description' => $name.' made from quality materials.',
                    'category_id' => $category->id,
                    'brand_id' => $brands[$i % $brands->count()]->id,
                    'size_group_id' => $sizeGroup->id,
                    'default_price' => $price,
                    'compare_at_price' => round($price * 1.25, 2),
                    'tax_rate' => 14,
                    'is_active' => true,
                    'is_online' => true,
                ],
            );
        }
    }
}
