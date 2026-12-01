<?php

namespace Database\Factories;

use App\Enums\PurchaseExpenseType;
use App\Models\GoodsReceipt;
use App\Models\PurchaseExpense;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseExpense>
 */
class PurchaseExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'goods_receipt_id' => null,
            'supplier_invoice_id' => null,
            'type' => PurchaseExpenseType::Other,
            'amount' => fake()->randomFloat(2, 50, 2000),
            'expense_date' => today(),
            'is_allocated' => false,
            'created_by' => User::factory(),
            'notes' => null,
        ];
    }

    public function freight(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => PurchaseExpenseType::Freight]);
    }

    public function customs(): static
    {
        return $this->state(fn (array $attributes): array => ['type' => PurchaseExpenseType::Customs]);
    }

    public function forReceipt(): static
    {
        return $this->state(fn (array $attributes): array => [
            'goods_receipt_id' => GoodsReceipt::factory(),
        ]);
    }

    public function forInvoice(): static
    {
        return $this->state(fn (array $attributes): array => [
            'supplier_invoice_id' => SupplierInvoice::factory(),
        ]);
    }

    public function allocated(): static
    {
        return $this->state(fn (array $attributes): array => ['is_allocated' => true]);
    }
}
