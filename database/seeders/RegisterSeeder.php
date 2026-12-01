<?php

namespace Database\Seeders;

use App\Enums\WarehouseType;
use App\Models\Branch;
use App\Models\Register;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class RegisterSeeder extends Seeder
{
    /**
     * Ensure each branch has a sellable warehouse and a register.
     */
    public function run(): void
    {
        foreach (Branch::query()->orderBy('id')->get() as $branch) {
            $warehouse = Warehouse::query()->firstOrCreate(
                ['code' => 'WH-'.$branch->code],
                [
                    'branch_id' => $branch->id,
                    'name' => $branch->name.' Warehouse',
                    'type' => WarehouseType::Branch,
                    'is_sellable' => true,
                    'is_active' => true,
                ],
            );

            Warehouse::query()->firstOrCreate(
                ['code' => 'BACK-'.$branch->code],
                [
                    'branch_id' => $branch->id,
                    'name' => $branch->name.' Backroom',
                    'type' => WarehouseType::Backroom,
                    'is_sellable' => false,
                    'is_active' => true,
                ],
            );

            Register::query()->firstOrCreate(
                ['branch_id' => $branch->id, 'name' => 'Register 1'],
                [
                    'warehouse_id' => $warehouse->id,
                    'is_active' => true,
                ],
            );
        }
    }
}
