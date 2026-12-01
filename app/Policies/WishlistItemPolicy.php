<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\WishlistItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class WishlistItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:WishlistItem');
    }

    public function view(User $user, WishlistItem $wishlistItem): bool
    {
        return $user->can('View:WishlistItem') && $this->canSeeRecord($user, $wishlistItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:WishlistItem');
    }

    public function update(User $user, WishlistItem $wishlistItem): bool
    {
        return $user->can('Update:WishlistItem') && $this->canSeeRecord($user, $wishlistItem);
    }

    public function delete(User $user, WishlistItem $wishlistItem): bool
    {
        return $user->can('Delete:WishlistItem') && $this->canSeeRecord($user, $wishlistItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:WishlistItem');
    }

    public function restore(User $user, WishlistItem $wishlistItem): bool
    {
        return $user->can('Restore:WishlistItem') && $this->canSeeRecord($user, $wishlistItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:WishlistItem');
    }

    public function forceDelete(User $user, WishlistItem $wishlistItem): bool
    {
        return $user->can('ForceDelete:WishlistItem') && $this->canSeeRecord($user, $wishlistItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:WishlistItem');
    }

    public function replicate(User $user, WishlistItem $wishlistItem): bool
    {
        return $user->can('Replicate:WishlistItem') && $this->canSeeRecord($user, $wishlistItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:WishlistItem');
    }
}
