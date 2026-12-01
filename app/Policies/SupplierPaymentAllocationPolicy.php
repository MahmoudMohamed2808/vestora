<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplierPaymentAllocation;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierPaymentAllocationPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SupplierPaymentAllocation');
    }

    public function view(User $user, SupplierPaymentAllocation $supplierPaymentAllocation): bool
    {
        return $user->can('View:SupplierPaymentAllocation') && $this->canSeeRecord($user, $supplierPaymentAllocation);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SupplierPaymentAllocation');
    }

    public function update(User $user, SupplierPaymentAllocation $supplierPaymentAllocation): bool
    {
        return $user->can('Update:SupplierPaymentAllocation') && $this->canSeeRecord($user, $supplierPaymentAllocation);
    }

    public function delete(User $user, SupplierPaymentAllocation $supplierPaymentAllocation): bool
    {
        return $user->can('Delete:SupplierPaymentAllocation') && $this->canSeeRecord($user, $supplierPaymentAllocation);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SupplierPaymentAllocation');
    }

    public function restore(User $user, SupplierPaymentAllocation $supplierPaymentAllocation): bool
    {
        return $user->can('Restore:SupplierPaymentAllocation') && $this->canSeeRecord($user, $supplierPaymentAllocation);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SupplierPaymentAllocation');
    }

    public function forceDelete(User $user, SupplierPaymentAllocation $supplierPaymentAllocation): bool
    {
        return $user->can('ForceDelete:SupplierPaymentAllocation') && $this->canSeeRecord($user, $supplierPaymentAllocation);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SupplierPaymentAllocation');
    }

    public function replicate(User $user, SupplierPaymentAllocation $supplierPaymentAllocation): bool
    {
        return $user->can('Replicate:SupplierPaymentAllocation') && $this->canSeeRecord($user, $supplierPaymentAllocation);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SupplierPaymentAllocation');
    }
}
