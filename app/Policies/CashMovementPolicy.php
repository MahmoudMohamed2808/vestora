<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CashMovement;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashMovementPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CashMovement');
    }

    public function view(User $user, CashMovement $cashMovement): bool
    {
        return $user->can('View:CashMovement') && $this->canSeeRecord($user, $cashMovement);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:CashMovement');
    }

    public function update(User $user, CashMovement $cashMovement): bool
    {
        return $user->can('Update:CashMovement') && $this->canSeeRecord($user, $cashMovement);
    }

    public function delete(User $user, CashMovement $cashMovement): bool
    {
        return $user->can('Delete:CashMovement') && $this->canSeeRecord($user, $cashMovement);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:CashMovement');
    }

    public function restore(User $user, CashMovement $cashMovement): bool
    {
        return $user->can('Restore:CashMovement') && $this->canSeeRecord($user, $cashMovement);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:CashMovement');
    }

    public function forceDelete(User $user, CashMovement $cashMovement): bool
    {
        return $user->can('ForceDelete:CashMovement') && $this->canSeeRecord($user, $cashMovement);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:CashMovement');
    }

    public function replicate(User $user, CashMovement $cashMovement): bool
    {
        return $user->can('Replicate:CashMovement') && $this->canSeeRecord($user, $cashMovement);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:CashMovement');
    }
}
