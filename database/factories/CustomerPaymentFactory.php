<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerPayment>
 */
class CustomerPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('CREC-#####')),
            'customer_id' => Customer::factory(),
            'payment_method_id' => PaymentMethod::factory(),
            'cashier_shift_id' => null,
            'amount' => fake()->randomFloat(2, 50, 5000),
            'paid_at' => now(),
            'reference' => fake()->bothify('REF-####'),
            'created_by' => User::factory(),
            'notes' => null,
        ];
    }
}
