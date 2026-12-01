<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'warehouse_id' => Warehouse::factory(),
            'type' => StockMovementType::ManualAdjustment,
            'quantity' => fake()->numberBetween(-20, 20),
            'balance_after' => fake()->numberBetween(0, 200),
            'unit_cost' => fake()->randomFloat(4, 20, 500),
            'reference_type' => null,
            'reference_id' => null,
            'user_id' => User::factory(),
            'note' => null,
            'occurred_at' => now(),
        ];
    }

    public function openingBalance(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => StockMovementType::OpeningBalance,
            'quantity' => fake()->numberBetween(1, 100),
        ]);
    }

    public function sale(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => StockMovementType::Sale,
            'quantity' => -fake()->numberBetween(1, 5),
        ]);
    }

    public function purchaseReceipt(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => StockMovementType::PurchaseReceipt,
            'quantity' => fake()->numberBetween(1, 50),
        ]);
    }
}
