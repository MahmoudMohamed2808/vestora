<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            PaymentMethodSeeder::class,
            SizeGroupSeeder::class,
            SizeSeeder::class,
            ColorSeeder::class,
            CategorySeeder::class,
            DocumentSequenceSeeder::class,
            AddonSeeder::class,
            WarehouseSeeder::class,
        ]);

        if (filter_var(env('ERP_DEMO_SEED', false), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoSeeder::class);
        }
    }
}
