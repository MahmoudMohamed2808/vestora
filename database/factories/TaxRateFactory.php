<?php

namespace Database\Factories;

use App\Models\TaxRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxRate>
 */
class TaxRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'VAT '.fake()->numberBetween(1, 25).'%',
            'code' => strtoupper(fake()->unique()->bothify('TAX##')),
            'rate' => fake()->randomFloat(2, 0, 25),
            'is_inclusive' => false,
            'is_active' => true,
        ];
    }

    public function vat(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'VAT 14%',
            'rate' => 14,
        ]);
    }

    public function zeroRated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Zero rated',
            'rate' => 0,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
