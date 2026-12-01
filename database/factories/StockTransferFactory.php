<?php

namespace Database\Factories;

use App\Enums\TransferStatus;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransfer>
 */
class StockTransferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('TRF-#####')),
            'from_warehouse_id' => Warehouse::factory(),
            'to_warehouse_id' => Warehouse::factory(),
            'status' => TransferStatus::Draft,
            'requested_by' => User::factory(),
            'approved_by' => null,
            'sent_by' => null,
            'received_by' => null,
            'approved_at' => null,
            'sent_at' => null,
            'received_at' => null,
            'notes' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TransferStatus::Approved,
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TransferStatus::Sent,
            'approved_by' => User::factory(),
            'approved_at' => now()->subDay(),
            'sent_by' => User::factory(),
            'sent_at' => now(),
        ]);
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TransferStatus::Received,
            'approved_by' => User::factory(),
            'approved_at' => now()->subDays(2),
            'sent_by' => User::factory(),
            'sent_at' => now()->subDay(),
            'received_by' => User::factory(),
            'received_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => TransferStatus::Cancelled]);
    }
}
