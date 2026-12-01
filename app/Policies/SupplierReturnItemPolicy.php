<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplierReturnItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierReturnItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SupplierReturnItem');
    }

    public function view(User $user, SupplierReturnItem $supplierReturnItem): bool
    {
        return $user->can('View:SupplierReturnItem') && $this->canSeeRecord($user, $supplierReturnItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SupplierReturnItem');
    }

    public function update(User $user, SupplierReturnItem $supplierReturnItem): bool
    {
        return $user->can('Update:SupplierReturnItem') && $this->canSeeRecord($user, $supplierReturnItem);
    }

    public function delete(User $user, SupplierReturnItem $supplierReturnItem): bool
    {
        return $user->can('Delete:SupplierReturnItem') && $this->canSeeRecord($user, $supplierReturnItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SupplierReturnItem');
    }

    public function restore(User $user, SupplierReturnItem $supplierReturnItem): bool
    {
        return $user->can('Restore:SupplierReturnItem') && $this->canSeeRecord($user, $supplierReturnItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SupplierReturnItem');
    }

    public function forceDelete(User $user, SupplierReturnItem $supplierReturnItem): bool
    {
        return $user->can('ForceDelete:SupplierReturnItem') && $this->canSeeRecord($user, $supplierReturnItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SupplierReturnItem');
    }

    public function replicate(User $user, SupplierReturnItem $supplierReturnItem): bool
    {
        return $user->can('Replicate:SupplierReturnItem') && $this->canSeeRecord($user, $supplierReturnItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SupplierReturnItem');
    }

    public function viewCost(User $user, SupplierReturnItem $supplierReturnItem): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $supplierReturnItem);
    }
}
