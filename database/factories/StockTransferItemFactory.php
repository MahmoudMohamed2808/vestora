<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransferItem>
 */
class StockTransferItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $requested = fake()->numberBetween(1, 30);

        return [
            'stock_transfer_id' => StockTransfer::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity_requested' => $requested,
            'quantity_sent' => 0,
            'quantity_received' => 0,
            'quantity_damaged' => 0,
            'unit_cost' => fake()->randomFloat(4, 20, 500),
            'note' => null,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity_sent' => $attributes['quantity_requested'],
        ]);
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity_sent' => $attributes['quantity_requested'],
            'quantity_received' => $attributes['quantity_requested'],
        ]);
    }
}
