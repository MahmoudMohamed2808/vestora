<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Banner;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class BannerPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Banner');
    }

    public function view(User $user, Banner $banner): bool
    {
        return $user->can('View:Banner') && $this->canSeeRecord($user, $banner);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Banner');
    }

    public function update(User $user, Banner $banner): bool
    {
        return $user->can('Update:Banner') && $this->canSeeRecord($user, $banner);
    }

    public function delete(User $user, Banner $banner): bool
    {
        return $user->can('Delete:Banner') && $this->canSeeRecord($user, $banner);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Banner');
    }

    public function restore(User $user, Banner $banner): bool
    {
        return $user->can('Restore:Banner') && $this->canSeeRecord($user, $banner);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Banner');
    }

    public function forceDelete(User $user, Banner $banner): bool
    {
        return $user->can('ForceDelete:Banner') && $this->canSeeRecord($user, $banner);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Banner');
    }

    public function replicate(User $user, Banner $banner): bool
    {
        return $user->can('Replicate:Banner') && $this->canSeeRecord($user, $banner);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Banner');
    }
}
