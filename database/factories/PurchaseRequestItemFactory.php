<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseRequestItem>
 */
class PurchaseRequestItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_request_id' => PurchaseRequest::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => fake()->numberBetween(1, 50),
            'suggested_supplier_id' => null,
            'note' => null,
        ];
    }

    public function withSupplier(): static
    {
        return $this->state(fn (array $attributes): array => [
            'suggested_supplier_id' => Supplier::factory(),
        ]);
    }
}
