<?php

namespace Database\Factories;

use App\Enums\PurchaseRequestStatus;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseRequest>
 */
class PurchaseRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('PR-#####')),
            'warehouse_id' => Warehouse::factory(),
            'status' => PurchaseRequestStatus::Draft,
            'requested_by' => User::factory(),
            'approved_by' => null,
            'submitted_at' => null,
            'approved_at' => null,
            'notes' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseRequestStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseRequestStatus::Approved,
            'submitted_at' => now()->subDay(),
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseRequestStatus::Rejected,
            'submitted_at' => now()->subDay(),
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function converted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseRequestStatus::Converted,
            'submitted_at' => now()->subDays(2),
            'approved_by' => User::factory(),
            'approved_at' => now()->subDay(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => PurchaseRequestStatus::Cancelled]);
    }
}
