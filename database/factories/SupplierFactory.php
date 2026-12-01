<?php

namespace Database\Factories;

use App\Enums\PaymentTerms;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SUP-####')),
            'name' => fake()->company(),
            'contact_person' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->companyEmail(),
            'address' => fake()->address(),
            'tax_number' => fake()->numerify('############'),
            'payment_terms' => PaymentTerms::Cash,
            'credit_days' => 0,
            'credit_limit' => null,
            'balance' => 0,
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function credit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_terms' => PaymentTerms::Credit,
            'credit_days' => 30,
            'credit_limit' => fake()->randomFloat(2, 10000, 100000),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
