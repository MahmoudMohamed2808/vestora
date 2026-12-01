<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StocktakeItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class StocktakeItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StocktakeItem');
    }

    public function view(User $user, StocktakeItem $stocktakeItem): bool
    {
        return $user->can('View:StocktakeItem') && $this->canSeeRecord($user, $stocktakeItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StocktakeItem');
    }

    public function update(User $user, StocktakeItem $stocktakeItem): bool
    {
        return $user->can('Update:StocktakeItem') && $this->canSeeRecord($user, $stocktakeItem);
    }

    public function delete(User $user, StocktakeItem $stocktakeItem): bool
    {
        return $user->can('Delete:StocktakeItem') && $this->canSeeRecord($user, $stocktakeItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:StocktakeItem');
    }

    public function restore(User $user, StocktakeItem $stocktakeItem): bool
    {
        return $user->can('Restore:StocktakeItem') && $this->canSeeRecord($user, $stocktakeItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:StocktakeItem');
    }

    public function forceDelete(User $user, StocktakeItem $stocktakeItem): bool
    {
        return $user->can('ForceDelete:StocktakeItem') && $this->canSeeRecord($user, $stocktakeItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:StocktakeItem');
    }

    public function replicate(User $user, StocktakeItem $stocktakeItem): bool
    {
        return $user->can('Replicate:StocktakeItem') && $this->canSeeRecord($user, $stocktakeItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:StocktakeItem');
    }

    public function viewCost(User $user, StocktakeItem $stocktakeItem): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $stocktakeItem);
    }
}
