<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Stocktake;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class StocktakePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Stocktake');
    }

    public function view(User $user, Stocktake $stocktake): bool
    {
        return $user->can('View:Stocktake') && $this->canSeeRecord($user, $stocktake);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Stocktake');
    }

    public function update(User $user, Stocktake $stocktake): bool
    {
        return $user->can('Update:Stocktake') && $this->canSeeRecord($user, $stocktake);
    }

    public function delete(User $user, Stocktake $stocktake): bool
    {
        return $user->can('Delete:Stocktake') && $this->canSeeRecord($user, $stocktake);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Stocktake');
    }

    public function restore(User $user, Stocktake $stocktake): bool
    {
        return $user->can('Restore:Stocktake') && $this->canSeeRecord($user, $stocktake);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Stocktake');
    }

    public function forceDelete(User $user, Stocktake $stocktake): bool
    {
        return $user->can('ForceDelete:Stocktake') && $this->canSeeRecord($user, $stocktake);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Stocktake');
    }

    public function replicate(User $user, Stocktake $stocktake): bool
    {
        return $user->can('Replicate:Stocktake') && $this->canSeeRecord($user, $stocktake);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Stocktake');
    }

    public function approve(User $user, Stocktake $stocktake): bool
    {
        return $user->can('approve-stocktake-variance') && $this->canSeeRecord($user, $stocktake);
    }
}
