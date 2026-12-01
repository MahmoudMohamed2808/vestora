<?php

namespace Database\Factories;

use App\Enums\OpenClosed;
use App\Models\Branch;
use App\Models\DailyClosing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyClosing>
 */
class DailyClosingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'business_date' => today(),
            'status' => OpenClosed::Open,
            'total_sales' => 0,
            'total_returns' => 0,
            'cash_expected' => 0,
            'cash_counted' => null,
            'difference' => null,
            'closed_by' => null,
            'closed_at' => null,
            'notes' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(function (array $attributes): array {
            $expected = fake()->randomFloat(2, 1000, 20000);
            $counted = $expected + fake()->randomFloat(2, -100, 100);

            return [
                'status' => OpenClosed::Closed,
                'total_sales' => $expected,
                'total_returns' => fake()->randomFloat(2, 0, 500),
                'cash_expected' => $expected,
                'cash_counted' => $counted,
                'difference' => round($counted - $expected, 2),
                'closed_by' => User::factory(),
                'closed_at' => now(),
            ];
        });
    }
}
