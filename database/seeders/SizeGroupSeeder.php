<?php

namespace Database\Seeders;

use App\Models\SizeGroup;
use Illuminate\Database\Seeder;

class SizeGroupSeeder extends Seeder
{
    /**
     * Seed the size groups used by the catalog.
     */
    public function run(): void
    {
        foreach (['Letter', 'Kids', 'Shoes'] as $name) {
            SizeGroup::query()->firstOrCreate(['name' => $name]);
        }
    }
}
