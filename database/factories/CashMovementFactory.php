<?php

namespace Database\Factories;

use App\Enums\CashMovementType;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashMovement>
 */
class CashMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cashier_shift_id' => CashierShift::factory(),
            'type' => CashMovementType::In,
            'amount' => fake()->randomFloat(2, 10, 1000),
            'reason' => fake()->sentence(3),
            'user_id' => User::factory(),
            'occurred_at' => now(),
        ];
    }

    public function cashIn(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => CashMovementType::In]);
    }

    public function cashOut(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => CashMovementType::Out]);
    }
}
