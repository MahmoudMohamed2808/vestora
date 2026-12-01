<?php

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('CPN-####')),
            'type' => CouponType::Percent,
            'value' => fake()->randomElement([5, 10, 15, 20]),
            'min_order_total' => null,
            'max_discount' => null,
            'max_uses' => null,
            'used_count' => 0,
            'applies_to_pos' => true,
            'applies_online' => true,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }

    public function percent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CouponType::Percent,
            'value' => fake()->randomElement([5, 10, 15, 20]),
        ]);
    }

    public function fixed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CouponType::Fixed,
            'value' => fake()->randomFloat(2, 20, 500),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
