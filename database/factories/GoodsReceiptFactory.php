<?php

namespace Database\Factories;

use App\Enums\GoodsReceiptStatus;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoodsReceipt>
 */
class GoodsReceiptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('GRN-#####')),
            'purchase_order_id' => null,
            'supplier_id' => Supplier::factory(),
            'warehouse_id' => Warehouse::factory(),
            'status' => GoodsReceiptStatus::Draft,
            'supplier_delivery_note' => fake()->bothify('DN-####'),
            'received_at' => null,
            'received_by' => User::factory(),
            'posted_by' => null,
            'posted_at' => null,
            'notes' => null,
        ];
    }

    public function forOrder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_order_id' => PurchaseOrder::factory(),
        ]);
    }

    public function inspecting(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => GoodsReceiptStatus::Inspecting,
            'received_at' => now(),
        ]);
    }

    public function posted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => GoodsReceiptStatus::Posted,
            'received_at' => now()->subDay(),
            'posted_by' => User::factory(),
            'posted_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => GoodsReceiptStatus::Cancelled]);
    }
}
