<?php

namespace Database\Factories;

use App\Enums\RefundMethod;
use App\Enums\SaleReturnStatus;
use App\Enums\SaleReturnType;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleReturn>
 */
class SaleReturnFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('SRET-#####')),
            'sale_id' => Sale::factory(),
            'branch_id' => null,
            'warehouse_id' => Warehouse::factory(),
            'customer_id' => null,
            'cashier_shift_id' => null,
            'type' => SaleReturnType::Return,
            'status' => SaleReturnStatus::Completed,
            'refund_method' => RefundMethod::Cash,
            'return_total' => 0,
            'refund_total' => 0,
            'exchange_difference' => 0,
            'exchange_sale_id' => null,
            'reason_code' => null,
            'created_by' => User::factory(),
            'approved_by' => null,
            'notes' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SaleReturnStatus::Pending]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleReturnStatus::Approved,
            'approved_by' => User::factory(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleReturnStatus::Completed,
            'approved_by' => User::factory(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SaleReturnStatus::Rejected]);
    }

    public function exchange(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => SaleReturnType::Exchange,
            'refund_method' => RefundMethod::None,
            'exchange_sale_id' => Sale::factory(),
        ]);
    }
}
