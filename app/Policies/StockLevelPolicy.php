<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StockLevel;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockLevelPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StockLevel');
    }

    public function view(User $user, StockLevel $stockLevel): bool
    {
        return $user->can('View:StockLevel') && $this->canSeeRecord($user, $stockLevel);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StockLevel');
    }

    public function update(User $user, StockLevel $stockLevel): bool
    {
        return $user->can('Update:StockLevel') && $this->canSeeRecord($user, $stockLevel);
    }

    public function delete(User $user, StockLevel $stockLevel): bool
    {
        return $user->can('Delete:StockLevel') && $this->canSeeRecord($user, $stockLevel);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:StockLevel');
    }

    public function restore(User $user, StockLevel $stockLevel): bool
    {
        return $user->can('Restore:StockLevel') && $this->canSeeRecord($user, $stockLevel);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:StockLevel');
    }

    public function forceDelete(User $user, StockLevel $stockLevel): bool
    {
        return $user->can('ForceDelete:StockLevel') && $this->canSeeRecord($user, $stockLevel);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:StockLevel');
    }

    public function replicate(User $user, StockLevel $stockLevel): bool
    {
        return $user->can('Replicate:StockLevel') && $this->canSeeRecord($user, $stockLevel);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:StockLevel');
    }

    public function adjust(User $user, StockLevel $stockLevel): bool
    {
        return $user->can('manual-stock-adjustment') && $this->canSeeRecord($user, $stockLevel);
    }

    public function viewCost(User $user, StockLevel $stockLevel): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $stockLevel);
    }
}
