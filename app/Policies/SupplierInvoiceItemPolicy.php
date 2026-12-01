<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupplierInvoiceItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierInvoiceItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SupplierInvoiceItem');
    }

    public function view(User $user, SupplierInvoiceItem $supplierInvoiceItem): bool
    {
        return $user->can('View:SupplierInvoiceItem') && $this->canSeeRecord($user, $supplierInvoiceItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SupplierInvoiceItem');
    }

    public function update(User $user, SupplierInvoiceItem $supplierInvoiceItem): bool
    {
        return $user->can('Update:SupplierInvoiceItem') && $this->canSeeRecord($user, $supplierInvoiceItem);
    }

    public function delete(User $user, SupplierInvoiceItem $supplierInvoiceItem): bool
    {
        return $user->can('Delete:SupplierInvoiceItem') && $this->canSeeRecord($user, $supplierInvoiceItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SupplierInvoiceItem');
    }

    public function restore(User $user, SupplierInvoiceItem $supplierInvoiceItem): bool
    {
        return $user->can('Restore:SupplierInvoiceItem') && $this->canSeeRecord($user, $supplierInvoiceItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SupplierInvoiceItem');
    }

    public function forceDelete(User $user, SupplierInvoiceItem $supplierInvoiceItem): bool
    {
        return $user->can('ForceDelete:SupplierInvoiceItem') && $this->canSeeRecord($user, $supplierInvoiceItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SupplierInvoiceItem');
    }

    public function replicate(User $user, SupplierInvoiceItem $supplierInvoiceItem): bool
    {
        return $user->can('Replicate:SupplierInvoiceItem') && $this->canSeeRecord($user, $supplierInvoiceItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SupplierInvoiceItem');
    }

    public function viewCost(User $user, SupplierInvoiceItem $supplierInvoiceItem): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $supplierInvoiceItem);
    }
}
