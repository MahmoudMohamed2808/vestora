<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGroup;
use App\Models\TaxRate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);
        $price = fake()->randomFloat(2, 150, 2500);

        return [
            'code' => strtoupper(fake()->unique()->bothify('PRD-####')),
            'name' => Str::title($name),
            'slug' => fake()->unique()->slug(3),
            'description' => fake()->paragraph(),
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'size_group_id' => SizeGroup::factory(),
            'tax_rate_id' => null,
            'default_price' => $price,
            'compare_at_price' => null,
            'tax_rate' => 14,
            'is_active' => true,
            'is_online' => false,
            'meta_title' => null,
            'meta_description' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => true,
            'is_online' => true,
        ]);
    }

    public function onSale(): static
    {
        return $this->state(fn (array $attributes): array => [
            'compare_at_price' => round(((float) $attributes['default_price']) * 1.25, 2),
        ]);
    }

    public function taxed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tax_rate_id' => TaxRate::factory(),
        ]);
    }
}
