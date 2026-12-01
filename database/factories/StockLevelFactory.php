<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockLevel>
 */
class StockLevelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'warehouse_id' => Warehouse::factory(),
            'on_hand' => fake()->numberBetween(0, 200),
            'reserved' => 0,
            'damaged' => 0,
            'last_counted_at' => null,
        ];
    }

    public function inStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'on_hand' => fake()->numberBetween(20, 200),
            'reserved' => 0,
        ]);
    }

    public function lowStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'on_hand' => fake()->numberBetween(0, 3),
            'reserved' => 0,
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'on_hand' => 0,
            'reserved' => 0,
        ]);
    }
}
