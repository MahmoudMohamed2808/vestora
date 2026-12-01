<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CashierShift;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashierShiftPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CashierShift');
    }

    public function view(User $user, CashierShift $cashierShift): bool
    {
        return $user->can('View:CashierShift') && $this->canSeeRecord($user, $cashierShift);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:CashierShift');
    }

    public function update(User $user, CashierShift $cashierShift): bool
    {
        return $user->can('Update:CashierShift') && $this->canSeeRecord($user, $cashierShift);
    }

    public function delete(User $user, CashierShift $cashierShift): bool
    {
        return $user->can('Delete:CashierShift') && $this->canSeeRecord($user, $cashierShift);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:CashierShift');
    }

    public function restore(User $user, CashierShift $cashierShift): bool
    {
        return $user->can('Restore:CashierShift') && $this->canSeeRecord($user, $cashierShift);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:CashierShift');
    }

    public function forceDelete(User $user, CashierShift $cashierShift): bool
    {
        return $user->can('ForceDelete:CashierShift') && $this->canSeeRecord($user, $cashierShift);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:CashierShift');
    }

    public function replicate(User $user, CashierShift $cashierShift): bool
    {
        return $user->can('Replicate:CashierShift') && $this->canSeeRecord($user, $cashierShift);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:CashierShift');
    }

    public function close(User $user, CashierShift $cashierShift): bool
    {
        return $user->can('close-shift') && $this->canSeeRecord($user, $cashierShift);
    }

    public function forceClose(User $user, CashierShift $cashierShift): bool
    {
        return $user->can('force-close-shift') && $this->canSeeRecord($user, $cashierShift);
    }
}
