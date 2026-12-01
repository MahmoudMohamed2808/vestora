<?php

namespace Database\Factories;

use App\Models\CostAdjustment;
use App\Models\GoodsReceipt;
use App\Models\ProductVariant;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CostAdjustment>
 */
class CostAdjustmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $oldCost = fake()->randomFloat(4, 20, 500);
        $newCost = fake()->randomFloat(4, 20, 500);

        return [
            'product_variant_id' => ProductVariant::factory(),
            'supplier_invoice_id' => null,
            'goods_receipt_id' => null,
            'old_average_cost' => $oldCost,
            'new_average_cost' => $newCost,
            'quantity_affected' => fake()->numberBetween(1, 100),
            'adjustment_amount' => round(($newCost - $oldCost) * fake()->numberBetween(1, 100), 2),
            'reason' => fake()->sentence(3),
            'created_by' => User::factory(),
            'applied_at' => now(),
        ];
    }

    public function forInvoice(): static
    {
        return $this->state(fn (array $attributes): array => [
            'supplier_invoice_id' => SupplierInvoice::factory(),
        ]);
    }

    public function forReceipt(): static
    {
        return $this->state(fn (array $attributes): array => [
            'goods_receipt_id' => GoodsReceipt::factory(),
        ]);
    }
}
