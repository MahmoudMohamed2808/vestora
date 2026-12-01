<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CostAdjustment;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CostAdjustmentPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CostAdjustment');
    }

    public function view(User $user, CostAdjustment $costAdjustment): bool
    {
        return $user->can('View:CostAdjustment') && $this->canSeeRecord($user, $costAdjustment);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:CostAdjustment');
    }

    public function update(User $user, CostAdjustment $costAdjustment): bool
    {
        return $user->can('Update:CostAdjustment') && $this->canSeeRecord($user, $costAdjustment);
    }

    public function delete(User $user, CostAdjustment $costAdjustment): bool
    {
        return $user->can('Delete:CostAdjustment') && $this->canSeeRecord($user, $costAdjustment);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:CostAdjustment');
    }

    public function restore(User $user, CostAdjustment $costAdjustment): bool
    {
        return $user->can('Restore:CostAdjustment') && $this->canSeeRecord($user, $costAdjustment);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:CostAdjustment');
    }

    public function forceDelete(User $user, CostAdjustment $costAdjustment): bool
    {
        return $user->can('ForceDelete:CostAdjustment') && $this->canSeeRecord($user, $costAdjustment);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:CostAdjustment');
    }

    public function replicate(User $user, CostAdjustment $costAdjustment): bool
    {
        return $user->can('Replicate:CostAdjustment') && $this->canSeeRecord($user, $costAdjustment);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:CostAdjustment');
    }

    public function viewCost(User $user, CostAdjustment $costAdjustment): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $costAdjustment);
    }
}
