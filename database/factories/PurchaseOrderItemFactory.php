<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrderItem>
 */
class PurchaseOrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 100);
        $unitCost = fake()->randomFloat(4, 20, 500);
        $discount = fake()->randomFloat(2, 0, 50);

        return [
            'purchase_order_id' => PurchaseOrder::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity_ordered' => $quantity,
            'quantity_received' => 0,
            'quantity_accepted' => 0,
            'unit_cost' => $unitCost,
            'discount' => $discount,
            'tax_rate' => 14,
            'tax_rate_id' => null,
            'line_total' => round(($quantity * $unitCost) - $discount, 2),
        ];
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity_received' => $attributes['quantity_ordered'],
            'quantity_accepted' => $attributes['quantity_ordered'],
        ]);
    }

    public function partiallyReceived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity_received' => max(1, (int) floor($attributes['quantity_ordered'] / 2)),
            'quantity_accepted' => max(1, (int) floor($attributes['quantity_ordered'] / 2)),
        ]);
    }
}
