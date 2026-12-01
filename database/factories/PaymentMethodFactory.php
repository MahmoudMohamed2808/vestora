<?php

namespace Database\Factories;

use App\Enums\PaymentMethodType;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'code' => strtoupper(fake()->unique()->bothify('PM-####')),
            'type' => PaymentMethodType::Cash,
            'is_active' => true,
            'available_in_pos' => true,
            'available_online' => false,
        ];
    }

    public function cash(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Cash',
            'type' => PaymentMethodType::Cash,
        ]);
    }

    public function card(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Card',
            'type' => PaymentMethodType::Card,
            'available_online' => true,
        ]);
    }

    public function wallet(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Wallet',
            'type' => PaymentMethodType::Wallet,
            'available_online' => true,
        ]);
    }

    public function cod(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Cash on delivery',
            'type' => PaymentMethodType::Cod,
            'available_in_pos' => false,
            'available_online' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}
