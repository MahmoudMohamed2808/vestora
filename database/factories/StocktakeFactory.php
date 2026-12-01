<?php

namespace Database\Factories;

use App\Enums\StocktakeStatus;
use App\Enums\StocktakeType;
use App\Models\Category;
use App\Models\Stocktake;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stocktake>
 */
class StocktakeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('STK-#####')),
            'warehouse_id' => Warehouse::factory(),
            'type' => StocktakeType::Full,
            'category_id' => null,
            'status' => StocktakeStatus::Draft,
            'created_by' => User::factory(),
            'approved_by' => null,
            'started_at' => null,
            'approved_at' => null,
            'notes' => null,
        ];
    }

    public function partial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => StocktakeType::Partial,
            'category_id' => Category::factory(),
        ]);
    }

    public function counting(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StocktakeStatus::Counting,
            'started_at' => now(),
        ]);
    }

    public function review(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StocktakeStatus::Review,
            'started_at' => now()->subDay(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StocktakeStatus::Approved,
            'started_at' => now()->subDays(2),
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => StocktakeStatus::Cancelled]);
    }
}
