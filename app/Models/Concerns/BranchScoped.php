<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\BranchScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Branch visibility for models whose data belongs to a branch.
 *
 * Company-wide roles see everything. Everyone else sees records in their own
 * branch plus records with no branch (central/main records). The scope is
 * opt-in: call `forUser()` on a query from a Filament resource or service.
 */
trait BranchScoped
{
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isCompanyWide()) {
            return $query;
        }

        $branchId = $user->branch_id;

        return $query->where(function (Builder $query) use ($branchId): void {
            foreach (BranchScope::pathsFor($this) as $path) {
                $query->orWhere(function (Builder $query) use ($path, $branchId): void {
                    $this->constrainToBranchPath($query, $path, $branchId);
                });
            }
        });
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->isCompanyWide()) {
            return true;
        }

        return static::query()
            ->whereKey($this->getKey())
            ->forUser($user)
            ->exists();
    }

    /**
     * @param  array<int, string>  $path
     */
    private function constrainToBranchPath(Builder $query, array $path, ?int $branchId): void
    {
        $column = array_pop($path);

        if ($path === []) {
            $this->constrainToBranchColumn($query, $column, $branchId);

            return;
        }

        $relation = implode('.', $path);

        $query->where(function (Builder $query) use ($relation, $column, $branchId): void {
            $query->whereHas($relation, fn (Builder $query): Builder => $this->constrainToBranchColumn($query, $column, $branchId))
                ->orWhereDoesntHave($relation);
        });
    }

    private function constrainToBranchColumn(Builder $query, string $column, ?int $branchId): Builder
    {
        return $query->where(function (Builder $query) use ($column, $branchId): void {
            $query->whereNull($column);

            if ($branchId !== null) {
                $query->orWhere($column, $branchId);
            }
        });
    }
}
