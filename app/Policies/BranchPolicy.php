<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class BranchPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Branch');
    }

    public function view(User $user, Branch $branch): bool
    {
        return $user->can('View:Branch') && $user->canAccessBranch($branch->getKey());
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Branch');
    }

    public function update(User $user, Branch $branch): bool
    {
        return $user->can('Update:Branch') && $user->canAccessBranch($branch->getKey());
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $user->can('Delete:Branch') && $user->canAccessBranch($branch->getKey());
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Branch');
    }

    public function restore(User $user, Branch $branch): bool
    {
        return $user->can('Restore:Branch') && $user->canAccessBranch($branch->getKey());
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Branch');
    }

    public function forceDelete(User $user, Branch $branch): bool
    {
        return $user->can('ForceDelete:Branch') && $user->canAccessBranch($branch->getKey());
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Branch');
    }

    public function replicate(User $user, Branch $branch): bool
    {
        return $user->can('Replicate:Branch') && $user->canAccessBranch($branch->getKey());
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Branch');
    }
}
