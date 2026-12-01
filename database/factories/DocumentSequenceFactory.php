<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\DocumentSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentSequence>
 */
class DocumentSequenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_type' => fake()->randomElement(['sale', 'purchase_order', 'goods_receipt', 'stock_transfer']),
            'branch_id' => Branch::factory(),
            'prefix' => strtoupper(fake()->lexify('???')),
            'year' => now()->year,
            'last_number' => 0,
            'padding' => 6,
        ];
    }
}
