<?php

namespace Database\Factories;

use App\Enums\SalePaymentStatus;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalePayment>
 */
class SalePaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(),
            'payment_method_id' => PaymentMethod::factory(),
            'cashier_shift_id' => null,
            'amount' => fake()->randomFloat(2, 50, 5000),
            'status' => SalePaymentStatus::Completed,
            'reference' => fake()->bothify('PAY-####'),
            'paid_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SalePaymentStatus::Pending,
            'paid_at' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SalePaymentStatus::Failed,
            'paid_at' => null,
        ]);
    }

    public function refunded(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SalePaymentStatus::Refunded]);
    }
}
