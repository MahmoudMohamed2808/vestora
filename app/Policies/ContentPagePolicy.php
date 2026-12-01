<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ContentPage;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ContentPagePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:ContentPage');
    }

    public function view(User $user, ContentPage $contentPage): bool
    {
        return $user->can('View:ContentPage') && $this->canSeeRecord($user, $contentPage);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:ContentPage');
    }

    public function update(User $user, ContentPage $contentPage): bool
    {
        return $user->can('Update:ContentPage') && $this->canSeeRecord($user, $contentPage);
    }

    public function delete(User $user, ContentPage $contentPage): bool
    {
        return $user->can('Delete:ContentPage') && $this->canSeeRecord($user, $contentPage);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:ContentPage');
    }

    public function restore(User $user, ContentPage $contentPage): bool
    {
        return $user->can('Restore:ContentPage') && $this->canSeeRecord($user, $contentPage);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:ContentPage');
    }

    public function forceDelete(User $user, ContentPage $contentPage): bool
    {
        return $user->can('ForceDelete:ContentPage') && $this->canSeeRecord($user, $contentPage);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:ContentPage');
    }

    public function replicate(User $user, ContentPage $contentPage): bool
    {
        return $user->can('Replicate:ContentPage') && $this->canSeeRecord($user, $contentPage);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:ContentPage');
    }
}
