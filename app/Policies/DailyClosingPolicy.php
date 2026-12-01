<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DailyClosing;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class DailyClosingPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:DailyClosing');
    }

    public function view(User $user, DailyClosing $dailyClosing): bool
    {
        return $user->can('View:DailyClosing') && $this->canSeeRecord($user, $dailyClosing);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:DailyClosing');
    }

    public function update(User $user, DailyClosing $dailyClosing): bool
    {
        return $user->can('Update:DailyClosing') && $this->canSeeRecord($user, $dailyClosing);
    }

    public function delete(User $user, DailyClosing $dailyClosing): bool
    {
        return $user->can('Delete:DailyClosing') && $this->canSeeRecord($user, $dailyClosing);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:DailyClosing');
    }

    public function restore(User $user, DailyClosing $dailyClosing): bool
    {
        return $user->can('Restore:DailyClosing') && $this->canSeeRecord($user, $dailyClosing);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:DailyClosing');
    }

    public function forceDelete(User $user, DailyClosing $dailyClosing): bool
    {
        return $user->can('ForceDelete:DailyClosing') && $this->canSeeRecord($user, $dailyClosing);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:DailyClosing');
    }

    public function replicate(User $user, DailyClosing $dailyClosing): bool
    {
        return $user->can('Replicate:DailyClosing') && $this->canSeeRecord($user, $dailyClosing);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:DailyClosing');
    }

    public function reopen(User $user, DailyClosing $dailyClosing): bool
    {
        return $user->can('reopen-day') && $this->canSeeRecord($user, $dailyClosing);
    }
}
