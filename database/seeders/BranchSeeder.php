<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Seed the demo branches.
     */
    public function run(): void
    {
        $branches = [
            [
                'code' => 'BR-CAIRO',
                'name' => 'Cairo Flagship',
                'city' => 'Cairo',
                'phone' => '+20 2 1234 5678',
                'is_online_fulfillment' => true,
            ],
            [
                'code' => 'BR-ALEX',
                'name' => 'Alexandria Branch',
                'city' => 'Alexandria',
                'phone' => '+20 3 1234 5678',
                'is_online_fulfillment' => false,
            ],
        ];

        foreach ($branches as $branch) {
            Branch::query()->updateOrCreate(
                ['code' => $branch['code']],
                $branch + ['is_active' => true],
            );
        }
    }
}
