<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplierInvoice;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierInvoicePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SupplierInvoice');
    }

    public function view(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('View:SupplierInvoice') && $this->canSeeRecord($user, $supplierInvoice);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SupplierInvoice');
    }

    public function update(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('Update:SupplierInvoice') && $this->canSeeRecord($user, $supplierInvoice);
    }

    public function delete(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('Delete:SupplierInvoice') && $this->canSeeRecord($user, $supplierInvoice);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SupplierInvoice');
    }

    public function restore(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('Restore:SupplierInvoice') && $this->canSeeRecord($user, $supplierInvoice);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SupplierInvoice');
    }

    public function forceDelete(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('ForceDelete:SupplierInvoice') && $this->canSeeRecord($user, $supplierInvoice);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SupplierInvoice');
    }

    public function replicate(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('Replicate:SupplierInvoice') && $this->canSeeRecord($user, $supplierInvoice);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SupplierInvoice');
    }

    public function approve(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('approve-invoice-variance') && $this->canSeeRecord($user, $supplierInvoice);
    }

    public function viewCost(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $supplierInvoice);
    }
}
