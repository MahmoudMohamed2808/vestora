<?php

namespace Database\Factories;

use App\Enums\WarehouseType;
use App\Models\Branch;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'name' => 'Warehouse '.fake()->unique()->numerify('###'),
            'code' => strtoupper(fake()->unique()->bothify('WH-###')),
            'type' => WarehouseType::Branch,
            'is_sellable' => true,
            'is_active' => true,
        ];
    }

    public function main(): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch_id' => null,
            'type' => WarehouseType::Main,
        ]);
    }

    public function backroom(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => WarehouseType::Backroom,
            'is_sellable' => false,
        ]);
    }

    public function damaged(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => WarehouseType::Damaged,
            'is_sellable' => false,
        ]);
    }

    public function notSellable(): static
    {
        return $this->state(fn (array $attributes): array => ['is_sellable' => false]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
