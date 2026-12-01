<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Sale;
use App\Models\SaleShipment;
use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleShipment>
 */
class SaleShipmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(),
            'shipping_zone_id' => ShippingZone::factory(),
            'recipient_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'governorate' => fake()->randomElement(['Cairo', 'Giza', 'Alexandria']),
            'city' => fake()->city(),
            'address_line' => fake()->streetAddress(),
            'courier' => fake()->company(),
            'tracking_number' => fake()->bothify('TRK-########'),
            'fee' => fake()->randomFloat(2, 20, 100),
            'cod_amount' => fake()->randomFloat(2, 0, 2000),
            'status' => ShipmentStatus::Pending,
            'shipped_at' => null,
            'delivered_at' => null,
        ];
    }

    public function packed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => ShipmentStatus::Packed]);
    }

    public function shipped(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ShipmentStatus::Shipped,
            'shipped_at' => now(),
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ShipmentStatus::Delivered,
            'shipped_at' => now()->subDay(),
            'delivered_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => ShipmentStatus::Failed]);
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => ShipmentStatus::Returned]);
    }
}
