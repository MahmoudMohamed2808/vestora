<?php

namespace Database\Factories;

use App\Enums\OpenClosed;
use App\Models\CashierShift;
use App\Models\Register;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashierShift>
 */
class CashierShiftFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'register_id' => Register::factory(),
            'user_id' => User::factory(),
            'status' => OpenClosed::Open,
            'opening_cash' => fake()->randomFloat(2, 100, 2000),
            'expected_cash' => null,
            'counted_cash' => null,
            'difference' => null,
            'opened_at' => now(),
            'closed_at' => null,
            'notes' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(function (array $attributes): array {
            $expected = fake()->randomFloat(2, 500, 5000);
            $counted = $expected + fake()->randomFloat(2, -50, 50);

            return [
                'status' => OpenClosed::Closed,
                'expected_cash' => $expected,
                'counted_cash' => $counted,
                'difference' => round($counted - $expected, 2),
                'opened_at' => now()->subHours(8),
                'closed_at' => now(),
            ];
        });
    }
}
