<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Brand;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class BrandPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Brand');
    }

    public function view(User $user, Brand $brand): bool
    {
        return $user->can('View:Brand') && $this->canSeeRecord($user, $brand);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Brand');
    }

    public function update(User $user, Brand $brand): bool
    {
        return $user->can('Update:Brand') && $this->canSeeRecord($user, $brand);
    }

    public function delete(User $user, Brand $brand): bool
    {
        return $user->can('Delete:Brand') && $this->canSeeRecord($user, $brand);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Brand');
    }

    public function restore(User $user, Brand $brand): bool
    {
        return $user->can('Restore:Brand') && $this->canSeeRecord($user, $brand);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Brand');
    }

    public function forceDelete(User $user, Brand $brand): bool
    {
        return $user->can('ForceDelete:Brand') && $this->canSeeRecord($user, $brand);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Brand');
    }

    public function replicate(User $user, Brand $brand): bool
    {
        return $user->can('Replicate:Brand') && $this->canSeeRecord($user, $brand);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Brand');
    }
}
