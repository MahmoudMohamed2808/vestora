<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SizeGroup;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SizeGroupPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SizeGroup');
    }

    public function view(User $user, SizeGroup $sizeGroup): bool
    {
        return $user->can('View:SizeGroup') && $this->canSeeRecord($user, $sizeGroup);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SizeGroup');
    }

    public function update(User $user, SizeGroup $sizeGroup): bool
    {
        return $user->can('Update:SizeGroup') && $this->canSeeRecord($user, $sizeGroup);
    }

    public function delete(User $user, SizeGroup $sizeGroup): bool
    {
        return $user->can('Delete:SizeGroup') && $this->canSeeRecord($user, $sizeGroup);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SizeGroup');
    }

    public function restore(User $user, SizeGroup $sizeGroup): bool
    {
        return $user->can('Restore:SizeGroup') && $this->canSeeRecord($user, $sizeGroup);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SizeGroup');
    }

    public function forceDelete(User $user, SizeGroup $sizeGroup): bool
    {
        return $user->can('ForceDelete:SizeGroup') && $this->canSeeRecord($user, $sizeGroup);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SizeGroup');
    }

    public function replicate(User $user, SizeGroup $sizeGroup): bool
    {
        return $user->can('Replicate:SizeGroup') && $this->canSeeRecord($user, $sizeGroup);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SizeGroup');
    }
}
