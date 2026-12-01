<?php

namespace App\Services\Finance;

use App\Enums\CashMovementType;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\Core\DocumentNumberService;
use Illuminate\Support\Collection;

class ExpenseService
{
    public function __construct(private DocumentNumberService $numbers) {}

    /**
     * Creates a dated expense. The optional receipt file is attached to the
     * "attachment" media collection. When a cash PaymentMethod and an open shift
     * are supplied, the matching cash movement is recorded in the same transaction.
     * Expenses are immutable: corrections are new dated entries, never edits.
     */
    public function create(Branch $branch, ExpenseCategory $category, float $amount, \DateTimeInterface $date, User $by, ?PaymentMethod $method = null, ?CashierShift $shift = null, array $data = []): Expense
    {
        throw new \LogicException('Not implemented');
    }

    /**
     * Adds cash in/out to an open shift. ShiftService::expectedCash includes these rows.
     */
    public function recordCashMovement(CashierShift $shift, CashMovementType $type, float $amount, string $reason, User $by): CashMovement
    {
        throw new \LogicException('Not implemented');
    }

    /**
     * Ordered by occurred_at.
     */
    public function forShift(CashierShift $shift): Collection
    {
        throw new \LogicException('Not implemented');
    }
}
