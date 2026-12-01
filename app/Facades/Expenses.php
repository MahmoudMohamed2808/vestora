<?php

namespace App\Facades;

use App\Services\Finance\ExpenseService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\Expense create(\App\Models\Branch $branch, \App\Models\ExpenseCategory $category, float $amount, \DateTimeInterface $date, \App\Models\User $by, ?\App\Models\PaymentMethod $method = null, ?\App\Models\CashierShift $shift = null, array $data = [])
 * @method static \App\Models\CashMovement recordCashMovement(\App\Models\CashierShift $shift, \App\Enums\CashMovementType $type, float $amount, string $reason, \App\Models\User $by)
 * @method static \Illuminate\Support\Collection forShift(\App\Models\CashierShift $shift)
 *
 * @see ExpenseService
 */
class Expenses extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ExpenseService::class;
    }
}
