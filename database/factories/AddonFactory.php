<?php

namespace Database\Factories;

use App\Models\Addon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Addon>
 */
class AddonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->lexify('addon-????'),
            'name' => fake()->words(2, true),
            'is_enabled' => false,
            'license_key' => null,
            'activated_at' => null,
            'expires_at' => null,
            'settings' => [],
        ];
    }

    public function enabled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_enabled' => true,
            'activated_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_enabled' => true,
            'activated_at' => now()->subYear(),
            'expires_at' => now()->subDay(),
        ]);
    }
}
