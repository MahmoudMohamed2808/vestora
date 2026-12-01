<?php

namespace App\Services\Sales;

use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\DailyClosing;
use App\Models\Register;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class ShiftService
{
    /**
     * One open shift per register.
     */
    public function open(Register $register, User $user, float $openingCash): CashierShift
    {
        throw new \LogicException('Not implemented');
    }

    public function current(Register $register): ?CashierShift
    {
        throw new \LogicException('Not implemented');
    }

    /**
     * opening + cash sales + cash receipts - refunds + cash in - cash out.
     */
    public function expectedCash(CashierShift $shift): float
    {
        throw new \LogicException('Not implemented');
    }

    public function close(CashierShift $shift, float $countedCash, User $by, ?string $notes = null): CashierShift
    {
        Gate::forUser($by)->authorize('close', $shift);

        throw new \LogicException('Not implemented');
    }

    public function closeDay(Branch $branch, \DateTimeInterface $date, float $cashCounted, User $by): DailyClosing
    {
        throw new \LogicException('Not implemented');
    }

    public function reopenDay(DailyClosing $closing, User $by, string $reason): DailyClosing
    {
        Gate::forUser($by)->authorize('reopen', $closing);

        throw new \LogicException('Not implemented');
    }
}
