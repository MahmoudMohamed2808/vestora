<?php

namespace Database\Factories;

use App\Enums\MatchStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierInvoice>
 */
class SupplierInvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('SINV-#####')),
            'supplier_invoice_number' => strtoupper(fake()->unique()->bothify('INV-#####')),
            'supplier_id' => Supplier::factory(),
            'purchase_order_id' => null,
            'status' => SupplierInvoiceStatus::Draft,
            'match_status' => MatchStatus::Pending,
            'invoice_date' => today(),
            'due_date' => today()->addDays(30),
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_total' => 0,
            'total' => 0,
            'paid_total' => 0,
            'variance_amount' => 0,
            'approved_by' => null,
            'approved_at' => null,
            'notes' => null,
        ];
    }

    public function forOrder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_order_id' => PurchaseOrder::factory(),
        ]);
    }

    public function matching(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SupplierInvoiceStatus::Matching]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SupplierInvoiceStatus::Approved,
            'match_status' => MatchStatus::Matched,
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function approvedWithVariance(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SupplierInvoiceStatus::ApprovedWithVariance,
            'match_status' => MatchStatus::Variance,
            'variance_amount' => fake()->randomFloat(2, 10, 500),
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function partiallyPaid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SupplierInvoiceStatus::PartiallyPaid,
            'match_status' => MatchStatus::Matched,
            'paid_total' => fake()->randomFloat(2, 1, 1000),
            'approved_by' => User::factory(),
            'approved_at' => now()->subDays(5),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SupplierInvoiceStatus::Paid,
            'match_status' => MatchStatus::Matched,
            'approved_by' => User::factory(),
            'approved_at' => now()->subDays(10),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SupplierInvoiceStatus::Cancelled]);
    }
}
