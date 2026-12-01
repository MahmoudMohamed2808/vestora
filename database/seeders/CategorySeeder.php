<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Seed the top-level categories and their sub-categories.
     */
    public function run(): void
    {
        $tree = [
            'Men' => ['Shirts', 'Trousers', 'Shoes', 'Outerwear'],
            'Women' => ['Dresses', 'Tops', 'Trousers', 'Shoes'],
            'Kids' => ['Boys', 'Girls', 'Shoes'],
        ];

        $sort = 0;

        foreach ($tree as $parentName => $children) {
            $parent = Category::query()->updateOrCreate(
                ['slug' => Str::slug($parentName)],
                [
                    'name' => $parentName,
                    'parent_id' => null,
                    'sort_order' => $sort++,
                    'is_active' => true,
                ],
            );

            foreach ($children as $childName) {
                Category::query()->updateOrCreate(
                    ['slug' => Str::slug($parentName.'-'.$childName)],
                    [
                        'name' => $childName,
                        'parent_id' => $parent->id,
                        'sort_order' => $sort++,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
