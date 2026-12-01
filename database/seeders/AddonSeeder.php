<?php

namespace Database\Seeders;

use App\Models\Addon;
use Illuminate\Database\Seeder;

class AddonSeeder extends Seeder
{
    /**
     * Seed the available add-ons (disabled by default).
     */
    public function run(): void
    {
        $addons = [
            'ecommerce' => 'E-commerce storefront',
            'loyalty' => 'Loyalty points',
            'advanced_reports' => 'Advanced reports',
            'api' => 'API access',
        ];

        foreach ($addons as $key => $name) {
            Addon::query()->updateOrCreate(
                ['key' => $key],
                [
                    'name' => $name,
                    'is_enabled' => false,
                    'license_key' => null,
                    'activated_at' => null,
                    'expires_at' => null,
                    'settings' => [],
                ],
            );
        }
    }
}
