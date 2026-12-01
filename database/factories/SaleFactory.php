<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Enums\SaleChannel;
use App\Enums\SaleStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('SALE-#####')),
            'channel' => SaleChannel::Pos,
            'status' => SaleStatus::Draft,
            'payment_status' => PaymentStatus::Unpaid,
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'register_id' => null,
            'cashier_shift_id' => null,
            'customer_id' => null,
            'user_id' => User::factory(),
            'coupon_id' => null,
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_fee' => 0,
            'total' => 0,
            'paid_total' => 0,
            'confirmed_at' => null,
            'completed_at' => null,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancel_reason' => null,
            'notes' => null,
        ];
    }

    public function pos(): static
    {
        return $this->state(fn (array $attributes): array => ['channel' => SaleChannel::Pos]);
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes): array => [
            'channel' => SaleChannel::Online,
            'customer_id' => Customer::factory(),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SaleStatus::Draft]);
    }

    public function held(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SaleStatus::Held]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SaleStatus::Pending]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }

    public function shipped(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleStatus::Shipped,
            'confirmed_at' => now()->subDay(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'confirmed_at' => now()->subHour(),
            'completed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_by' => User::factory(),
            'cancel_reason' => fake()->sentence(3),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_status' => PaymentStatus::Paid,
        ]);
    }
}
