<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\ProductVariant;
use App\Models\SaleItem;
use App\Models\StockReservation;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockReservation>
 */
class StockReservationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'warehouse_id' => Warehouse::factory(),
            'sale_item_id' => SaleItem::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'status' => ReservationStatus::Active,
            'expires_at' => now()->addHour(),
            'released_at' => null,
        ];
    }

    public function released(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Released,
            'released_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Expired,
            'expires_at' => now()->subHour(),
        ]);
    }

    public function fulfilled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Fulfilled,
        ]);
    }
}
