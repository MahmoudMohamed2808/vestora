<?php

namespace Database\Factories;

use App\Models\Size;
use App\Models\SizeGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Size>
 */
class SizeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'size_group_id' => SizeGroup::factory(),
            'name' => fake()->randomElement(['S', 'M', 'L', 'XL', 'XXL']),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }

    public function letter(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => fake()->randomElement(['S', 'M', 'L', 'XL', 'XXL']),
        ]);
    }

    public function kids(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => fake()->randomElement(['2Y', '4Y', '6Y', '8Y', '10Y']),
        ]);
    }

    public function shoes(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => (string) fake()->numberBetween(38, 46),
        ]);
    }
}
