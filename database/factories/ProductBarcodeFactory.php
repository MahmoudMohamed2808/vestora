<?php

namespace Database\Factories;

use App\Enums\BarcodeType;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductBarcode>
 */
class ProductBarcodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'barcode' => fake()->unique()->ean13(),
            'type' => BarcodeType::Internal,
            'supplier_id' => null,
            'is_primary' => true,
        ];
    }

    public function supplier(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => BarcodeType::Supplier,
            'supplier_id' => Supplier::factory(),
            'is_primary' => false,
        ]);
    }

    public function secondary(): static
    {
        return $this->state(fn (array $attributes): array => ['is_primary' => false]);
    }
}
