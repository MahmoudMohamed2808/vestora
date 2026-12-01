<?php

namespace Database\Factories;

use App\Models\PaymentMethod;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierPayment>
 */
class SupplierPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('SPAY-#####')),
            'supplier_id' => Supplier::factory(),
            'payment_method_id' => PaymentMethod::factory(),
            'amount' => fake()->randomFloat(2, 100, 10000),
            'paid_at' => today(),
            'reference' => fake()->bothify('REF-####'),
            'created_by' => User::factory(),
            'notes' => null,
        ];
    }
}
