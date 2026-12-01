<?php

namespace Database\Factories;

use App\Enums\ReturnCondition;
use App\Models\ProductVariant;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleReturnItem>
 */
class SaleReturnItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_return_id' => SaleReturn::factory(),
            'sale_item_id' => SaleItem::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => fake()->numberBetween(1, 3),
            'unit_price' => fake()->randomFloat(2, 100, 2000),
            'unit_cost' => fake()->randomFloat(4, 20, 900),
            'condition' => ReturnCondition::Resellable,
            'restock' => true,
            'reason_code' => null,
        ];
    }

    public function damaged(): static
    {
        return $this->state(fn (array $attributes): array => [
            'condition' => ReturnCondition::Damaged,
            'restock' => false,
        ]);
    }
}
