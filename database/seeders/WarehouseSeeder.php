<?php

namespace Database\Seeders;

use App\Enums\WarehouseType;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    /**
     * Seed the central warehouse.
     */
    public function run(): void
    {
        Warehouse::query()->updateOrCreate(
            ['code' => 'WH-MAIN'],
            [
                'branch_id' => null,
                'name' => 'Main Warehouse',
                'type' => WarehouseType::Main,
                'is_sellable' => true,
                'is_active' => true,
            ],
        );
    }
}
