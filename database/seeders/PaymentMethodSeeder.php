<?php

namespace Database\Seeders;

use App\Enums\PaymentMethodType;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Seed the payment methods used by the POS and the storefront.
     */
    public function run(): void
    {
        $methods = [
            [
                'code' => 'cash',
                'name' => 'Cash',
                'type' => PaymentMethodType::Cash,
                'available_in_pos' => true,
                'available_online' => false,
            ],
            [
                'code' => 'card',
                'name' => 'Card',
                'type' => PaymentMethodType::Card,
                'available_in_pos' => true,
                'available_online' => true,
            ],
            [
                'code' => 'wallet',
                'name' => 'Wallet',
                'type' => PaymentMethodType::Wallet,
                'available_in_pos' => true,
                'available_online' => true,
            ],
            [
                'code' => 'cod',
                'name' => 'Cash on delivery',
                'type' => PaymentMethodType::Cod,
                'available_in_pos' => false,
                'available_online' => true,
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::query()->updateOrCreate(
                ['code' => $method['code']],
                $method + ['is_active' => true],
            );
        }
    }
}
