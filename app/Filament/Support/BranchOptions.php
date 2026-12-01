<?php

namespace App\Filament\Support;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class BranchOptions
{
    /**
     * @return array<int, string>
     */
    public static function options(?User $user = null): array
    {
        return self::query($user)->pluck('name', 'id')->all();
    }

    public static function query(?User $user = null): Builder
    {
        return self::constrain(Branch::query()->orderBy('name'), $user);
    }

    public static function constrain(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if ($user instanceof User && ! $user->isCompanyWide()) {
            $query->whereKey($user->branch_id);
        }

        return $query;
    }
}
