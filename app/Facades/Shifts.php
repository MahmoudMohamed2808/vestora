<?php

namespace App\Facades;

use App\Services\Sales\ShiftService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\CashierShift open(\App\Models\Register $register, \App\Models\User $user, float $openingCash)
 * @method static ?\App\Models\CashierShift current(\App\Models\Register $register)
 * @method static float expectedCash(\App\Models\CashierShift $shift)
 * @method static \App\Models\CashierShift close(\App\Models\CashierShift $shift, float $countedCash, \App\Models\User $by, ?string $notes = null)
 * @method static \App\Models\DailyClosing closeDay(\App\Models\Branch $branch, \DateTimeInterface $date, float $cashCounted, \App\Models\User $by)
 * @method static \App\Models\DailyClosing reopenDay(\App\Models\DailyClosing $closing, \App\Models\User $by, string $reason)
 *
 * @see ShiftService
 */
class Shifts extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ShiftService::class;
    }
}
