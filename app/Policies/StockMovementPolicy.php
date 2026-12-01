<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StockMovement;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockMovementPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StockMovement');
    }

    public function view(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('View:StockMovement') && $this->canSeeRecord($user, $stockMovement);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StockMovement');
    }

    public function update(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('Update:StockMovement') && $this->canSeeRecord($user, $stockMovement);
    }

    public function delete(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('Delete:StockMovement') && $this->canSeeRecord($user, $stockMovement);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:StockMovement');
    }

    public function restore(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('Restore:StockMovement') && $this->canSeeRecord($user, $stockMovement);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:StockMovement');
    }

    public function forceDelete(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('ForceDelete:StockMovement') && $this->canSeeRecord($user, $stockMovement);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:StockMovement');
    }

    public function replicate(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('Replicate:StockMovement') && $this->canSeeRecord($user, $stockMovement);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:StockMovement');
    }

    public function viewCost(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $stockMovement);
    }
}
