<?php

namespace Database\Factories;

use App\Enums\PaymentTerms;
use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('PO-#####')),
            'supplier_id' => Supplier::factory(),
            'warehouse_id' => Warehouse::factory(),
            'purchase_request_id' => null,
            'status' => PurchaseOrderStatus::Draft,
            'order_date' => today(),
            'expected_date' => today()->addWeek(),
            'payment_terms' => PaymentTerms::Cash,
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_total' => 0,
            'total' => 0,
            'created_by' => User::factory(),
            'approved_by' => null,
            'approved_at' => null,
            'notes' => null,
        ];
    }

    public function fromRequest(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_request_id' => PurchaseRequest::factory(),
        ]);
    }

    public function pendingApproval(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => PurchaseOrderStatus::PendingApproval]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseOrderStatus::Approved,
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseOrderStatus::Sent,
            'approved_by' => User::factory(),
            'approved_at' => now()->subDay(),
        ]);
    }

    public function partiallyReceived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseOrderStatus::PartiallyReceived,
            'approved_by' => User::factory(),
            'approved_at' => now()->subDays(3),
        ]);
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseOrderStatus::Received,
            'approved_by' => User::factory(),
            'approved_at' => now()->subWeek(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PurchaseOrderStatus::Closed,
            'approved_by' => User::factory(),
            'approved_at' => now()->subWeek(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => PurchaseOrderStatus::Cancelled]);
    }
}
