<?php

namespace Database\Factories;

use App\Enums\SupplierReturnStatus;
use App\Models\GoodsReceipt;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierReturn>
 */
class SupplierReturnFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('SR-#####')),
            'supplier_id' => Supplier::factory(),
            'warehouse_id' => Warehouse::factory(),
            'goods_receipt_id' => null,
            'status' => SupplierReturnStatus::Draft,
            'reason' => fake()->sentence(3),
            'total_value' => 0,
            'credit_note_number' => null,
            'credit_amount' => null,
            'created_by' => User::factory(),
            'approved_by' => null,
            'approved_at' => null,
            'shipped_at' => null,
            'settled_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SupplierReturnStatus::Approved,
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function shipped(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SupplierReturnStatus::Shipped,
            'approved_by' => User::factory(),
            'approved_at' => now()->subDay(),
            'shipped_at' => now(),
        ]);
    }

    public function settled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SupplierReturnStatus::Settled,
            'approved_by' => User::factory(),
            'approved_at' => now()->subDays(5),
            'shipped_at' => now()->subDays(3),
            'settled_at' => now(),
            'credit_note_number' => fake()->bothify('CN-####'),
            'credit_amount' => fake()->randomFloat(2, 100, 5000),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SupplierReturnStatus::Cancelled,
            'goods_receipt_id' => GoodsReceipt::factory(),
        ]);
    }
}
