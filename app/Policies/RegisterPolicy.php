<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Register;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class RegisterPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Register');
    }

    public function view(User $user, Register $register): bool
    {
        return $user->can('View:Register') && $this->canSeeRecord($user, $register);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Register');
    }

    public function update(User $user, Register $register): bool
    {
        return $user->can('Update:Register') && $this->canSeeRecord($user, $register);
    }

    public function delete(User $user, Register $register): bool
    {
        return $user->can('Delete:Register') && $this->canSeeRecord($user, $register);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Register');
    }

    public function restore(User $user, Register $register): bool
    {
        return $user->can('Restore:Register') && $this->canSeeRecord($user, $register);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Register');
    }

    public function forceDelete(User $user, Register $register): bool
    {
        return $user->can('ForceDelete:Register') && $this->canSeeRecord($user, $register);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Register');
    }

    public function replicate(User $user, Register $register): bool
    {
        return $user->can('Replicate:Register') && $this->canSeeRecord($user, $register);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Register');
    }
}
