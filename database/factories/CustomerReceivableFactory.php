<?php

namespace Database\Factories;

use App\Enums\ReceivableStatus;
use App\Models\Customer;
use App\Models\CustomerReceivable;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerReceivable>
 */
class CustomerReceivableFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('AR-#####')),
            'customer_id' => Customer::factory(),
            'sale_id' => null,
            'status' => ReceivableStatus::Open,
            'amount' => fake()->randomFloat(2, 100, 5000),
            'paid_amount' => 0,
            'written_off_amount' => 0,
            'due_date' => today()->addDays(30),
            'settled_at' => null,
            'created_by' => User::factory(),
            'notes' => null,
        ];
    }

    public function partial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReceivableStatus::Partial,
            'paid_amount' => round($attributes['amount'] / 2, 2),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReceivableStatus::Paid,
            'paid_amount' => $attributes['amount'],
            'settled_at' => now(),
        ]);
    }

    public function writtenOff(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReceivableStatus::WrittenOff,
            'written_off_amount' => $attributes['amount'],
            'settled_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'due_date' => today()->subDays(10),
        ]);
    }
}
