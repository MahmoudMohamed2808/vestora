<?php

namespace Database\Seeders;

use App\Models\Size;
use App\Models\SizeGroup;
use Illuminate\Database\Seeder;

class SizeSeeder extends Seeder
{
    /**
     * Seed the sizes for each size group.
     */
    public function run(): void
    {
        $groups = [
            'Letter' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
            'Kids' => ['2Y', '4Y', '6Y', '8Y', '10Y', '12Y'],
            'Shoes' => ['38', '39', '40', '41', '42', '43', '44', '45', '46'],
        ];

        foreach ($groups as $groupName => $sizes) {
            $group = SizeGroup::query()->where('name', $groupName)->firstOrFail();

            foreach ($sizes as $index => $name) {
                Size::query()->updateOrCreate(
                    ['size_group_id' => $group->id, 'name' => $name],
                    ['sort_order' => $index],
                );
            }
        }
    }
}
