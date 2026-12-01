<?php

namespace Database\Factories;

use App\Models\ProductVariant;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierReturnItem>
 */
class SupplierReturnItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_return_id' => SupplierReturn::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => fake()->numberBetween(1, 20),
            'unit_cost' => fake()->randomFloat(4, 20, 500),
            'reason' => fake()->sentence(2),
        ];
    }
}
