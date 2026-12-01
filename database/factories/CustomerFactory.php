<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'name' => fake()->name(),
            'phone' => fake()->unique()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'gender' => fake()->randomElement(['male', 'female']),
            'birth_date' => fake()->date(),
            'store_credit' => 0,
            'credit_limit' => 0,
            'balance' => 0,
            'loyalty_points' => fake()->numberBetween(0, 500),
            'notes' => null,
        ];
    }

    public function withUser(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => User::factory(),
        ]);
    }

    public function withCredit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'credit_limit' => fake()->randomFloat(2, 1000, 20000),
            'balance' => fake()->randomFloat(2, 0, 1000),
        ]);
    }
}
