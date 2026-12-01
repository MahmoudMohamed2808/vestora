<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Addon;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class AddonPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Addon');
    }

    public function view(User $user, Addon $addon): bool
    {
        return $user->can('View:Addon') && $this->canSeeRecord($user, $addon);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Addon');
    }

    public function update(User $user, Addon $addon): bool
    {
        return $user->can('Update:Addon') && $this->canSeeRecord($user, $addon);
    }

    public function delete(User $user, Addon $addon): bool
    {
        return $user->can('Delete:Addon') && $this->canSeeRecord($user, $addon);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Addon');
    }

    public function restore(User $user, Addon $addon): bool
    {
        return $user->can('Restore:Addon') && $this->canSeeRecord($user, $addon);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Addon');
    }

    public function forceDelete(User $user, Addon $addon): bool
    {
        return $user->can('ForceDelete:Addon') && $this->canSeeRecord($user, $addon);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Addon');
    }

    public function replicate(User $user, Addon $addon): bool
    {
        return $user->can('Replicate:Addon') && $this->canSeeRecord($user, $addon);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Addon');
    }

    public function manage(User $user, Addon $addon): bool
    {
        return $user->can('manage-addons') && $this->canSeeRecord($user, $addon);
    }
}
