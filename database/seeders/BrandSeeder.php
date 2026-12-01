<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    /**
     * Seed the demo brands.
     */
    public function run(): void
    {
        $brands = [
            'Nike',
            'Adidas',
            'Zara',
            'H&M',
            'LC Waikiki',
            'Mango',
        ];

        foreach ($brands as $name) {
            Brand::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true],
            );
        }
    }
}
