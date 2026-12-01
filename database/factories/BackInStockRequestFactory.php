<?php

namespace Database\Factories;

use App\Models\BackInStockRequest;
use App\Models\Customer;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BackInStockRequest>
 */
class BackInStockRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'customer_id' => null,
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'notified_at' => null,
        ];
    }

    public function forCustomer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_id' => Customer::factory(),
        ]);
    }

    public function notified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'notified_at' => now(),
        ]);
    }
}
