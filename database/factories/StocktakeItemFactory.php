<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StocktakeItem>
 */
class StocktakeItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stocktake_id' => Stocktake::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'system_quantity' => fake()->numberBetween(0, 100),
            'counted_quantity' => null,
            'variance' => null,
            'variance_value' => null,
            'reason' => null,
            'counted_by' => null,
        ];
    }

    public function counted(): static
    {
        return $this->state(function (array $attributes): array {
            $counted = fake()->numberBetween(0, 100);

            return [
                'counted_quantity' => $counted,
                'variance' => $counted - $attributes['system_quantity'],
                'counted_by' => User::factory(),
            ];
        });
    }

    public function withVariance(): static
    {
        return $this->state(function (array $attributes): array {
            $counted = max(0, $attributes['system_quantity'] - fake()->numberBetween(1, 10));

            return [
                'counted_quantity' => $counted,
                'variance' => $counted - $attributes['system_quantity'],
                'variance_value' => ($counted - $attributes['system_quantity']) * fake()->randomFloat(2, 20, 200),
                'reason' => 'Count variance',
                'counted_by' => User::factory(),
            ];
        });
    }
}
