<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => strtoupper(fake()->unique()->bothify('EXP-#####')),
            'branch_id' => Branch::factory(),
            'expense_category_id' => ExpenseCategory::factory(),
            'payment_method_id' => null,
            'cashier_shift_id' => null,
            'amount' => fake()->randomFloat(2, 50, 5000),
            'expense_date' => today(),
            'reference' => fake()->bothify('DOC-####'),
            'created_by' => User::factory(),
            'notes' => null,
        ];
    }

    public function cash(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method_id' => PaymentMethod::factory(),
        ]);
    }

    public function fromShift(): static
    {
        return $this->state(fn (array $attributes): array => [
            'cashier_shift_id' => CashierShift::factory(),
        ]);
    }
}
