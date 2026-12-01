<?php

namespace Database\Factories;

use App\Models\CustomerPayment;
use App\Models\CustomerPaymentAllocation;
use App\Models\CustomerReceivable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerPaymentAllocation>
 */
class CustomerPaymentAllocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_payment_id' => CustomerPayment::factory(),
            'customer_receivable_id' => CustomerReceivable::factory(),
            'amount' => fake()->randomFloat(2, 50, 3000),
        ];
    }
}
