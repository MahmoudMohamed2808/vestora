<?php

namespace Database\Factories;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\ProductVariant;
use App\Models\PurchaseOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoodsReceiptItem>
 */
class GoodsReceiptItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $received = fake()->numberBetween(1, 50);

        return [
            'goods_receipt_id' => GoodsReceipt::factory(),
            'purchase_order_item_id' => null,
            'product_variant_id' => ProductVariant::factory(),
            'quantity_received' => $received,
            'quantity_accepted' => $received,
            'quantity_damaged' => 0,
            'quantity_short' => 0,
            'unit_cost' => fake()->randomFloat(4, 20, 500),
            'note' => null,
        ];
    }

    public function forOrderItem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_order_item_id' => PurchaseOrderItem::factory(),
        ]);
    }

    public function withDamage(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity_damaged' => fake()->numberBetween(1, 3),
            'quantity_accepted' => max(0, $attributes['quantity_received'] - fake()->numberBetween(1, 3)),
        ]);
    }

    public function short(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity_short' => fake()->numberBetween(1, 5),
        ]);
    }
}
