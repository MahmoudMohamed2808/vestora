<?php

namespace Database\Factories;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'color_id' => Color::factory(),
            'size_id' => Size::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-#####')),
            'price' => null,
            'compare_at_price' => null,
            'average_cost' => fake()->randomFloat(4, 20, 500),
            'last_purchase_cost' => fake()->randomFloat(4, 20, 500),
            'reorder_level' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }

    public function withPrice(): static
    {
        return $this->state(fn (array $attributes): array => [
            'price' => fake()->randomFloat(2, 150, 2500),
        ]);
    }

    public function onSale(): static
    {
        return $this->state(fn (array $attributes): array => [
            'price' => fake()->randomFloat(2, 150, 2500),
            'compare_at_price' => fake()->randomFloat(2, 2600, 3500),
        ]);
    }
}
