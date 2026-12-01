<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Warehouse;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class WarehousePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Warehouse');
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $user->can('View:Warehouse') && $this->canSeeRecord($user, $warehouse);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Warehouse');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $user->can('Update:Warehouse') && $this->canSeeRecord($user, $warehouse);
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $user->can('Delete:Warehouse') && $this->canSeeRecord($user, $warehouse);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Warehouse');
    }

    public function restore(User $user, Warehouse $warehouse): bool
    {
        return $user->can('Restore:Warehouse') && $this->canSeeRecord($user, $warehouse);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Warehouse');
    }

    public function forceDelete(User $user, Warehouse $warehouse): bool
    {
        return $user->can('ForceDelete:Warehouse') && $this->canSeeRecord($user, $warehouse);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Warehouse');
    }

    public function replicate(User $user, Warehouse $warehouse): bool
    {
        return $user->can('Replicate:Warehouse') && $this->canSeeRecord($user, $warehouse);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Warehouse');
    }
}
