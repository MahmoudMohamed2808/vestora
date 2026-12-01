<?php

namespace Database\Factories;

use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingZone>
 */
class ShippingZoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city().' zone',
            'governorates' => [fake()->randomElement(['Cairo', 'Giza', 'Alexandria', 'Dakahlia'])],
            'fee' => fake()->randomFloat(2, 20, 100),
            'free_shipping_over' => fake()->optional()->randomFloat(2, 500, 2000),
            'estimated_days' => fake()->numberBetween(1, 7),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
