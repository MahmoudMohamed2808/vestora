<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleItem>
 */
class SaleItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 5);
        $unitPrice = fake()->randomFloat(2, 100, 2000);
        $unitCost = fake()->randomFloat(4, 20, 900);
        $taxRate = 14;
        $net = $quantity * $unitPrice;
        $tax = round($net * ($taxRate / 100), 2);

        return [
            'sale_id' => Sale::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => $quantity,
            'returned_quantity' => 0,
            'unit_price' => $unitPrice,
            'unit_cost' => $unitCost,
            'discount_amount' => 0,
            'discount_approved_by' => null,
            'tax_rate' => $taxRate,
            'tax_rate_id' => null,
            'tax_amount' => $tax,
            'line_total' => $net + $tax,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'returned_quantity' => $attributes['quantity'],
        ]);
    }

    public function discounted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'discount_amount' => fake()->randomFloat(2, 5, 100),
        ]);
    }
}
