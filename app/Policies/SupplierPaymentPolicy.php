<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplierPayment;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierPaymentPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SupplierPayment');
    }

    public function view(User $user, SupplierPayment $supplierPayment): bool
    {
        return $user->can('View:SupplierPayment') && $this->canSeeRecord($user, $supplierPayment);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SupplierPayment');
    }

    public function update(User $user, SupplierPayment $supplierPayment): bool
    {
        return $user->can('Update:SupplierPayment') && $this->canSeeRecord($user, $supplierPayment);
    }

    public function delete(User $user, SupplierPayment $supplierPayment): bool
    {
        return $user->can('Delete:SupplierPayment') && $this->canSeeRecord($user, $supplierPayment);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SupplierPayment');
    }

    public function restore(User $user, SupplierPayment $supplierPayment): bool
    {
        return $user->can('Restore:SupplierPayment') && $this->canSeeRecord($user, $supplierPayment);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SupplierPayment');
    }

    public function forceDelete(User $user, SupplierPayment $supplierPayment): bool
    {
        return $user->can('ForceDelete:SupplierPayment') && $this->canSeeRecord($user, $supplierPayment);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SupplierPayment');
    }

    public function replicate(User $user, SupplierPayment $supplierPayment): bool
    {
        return $user->can('Replicate:SupplierPayment') && $this->canSeeRecord($user, $supplierPayment);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SupplierPayment');
    }
}
