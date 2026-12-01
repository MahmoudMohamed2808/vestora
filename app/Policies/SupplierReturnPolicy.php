<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplierReturn;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierReturnPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SupplierReturn');
    }

    public function view(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->can('View:SupplierReturn') && $this->canSeeRecord($user, $supplierReturn);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SupplierReturn');
    }

    public function update(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->can('Update:SupplierReturn') && $this->canSeeRecord($user, $supplierReturn);
    }

    public function delete(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->can('Delete:SupplierReturn') && $this->canSeeRecord($user, $supplierReturn);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SupplierReturn');
    }

    public function restore(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->can('Restore:SupplierReturn') && $this->canSeeRecord($user, $supplierReturn);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SupplierReturn');
    }

    public function forceDelete(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->can('ForceDelete:SupplierReturn') && $this->canSeeRecord($user, $supplierReturn);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SupplierReturn');
    }

    public function replicate(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->can('Replicate:SupplierReturn') && $this->canSeeRecord($user, $supplierReturn);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SupplierReturn');
    }

    public function approve(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->can('approve-supplier-return') && $this->canSeeRecord($user, $supplierReturn);
    }

    public function viewCost(User $user, SupplierReturn $supplierReturn): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $supplierReturn);
    }
}
