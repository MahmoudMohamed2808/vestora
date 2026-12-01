<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SalePayment;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SalePaymentPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SalePayment');
    }

    public function view(User $user, SalePayment $salePayment): bool
    {
        return $user->can('View:SalePayment') && $this->canSeeRecord($user, $salePayment);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SalePayment');
    }

    public function update(User $user, SalePayment $salePayment): bool
    {
        return $user->can('Update:SalePayment') && $this->canSeeRecord($user, $salePayment);
    }

    public function delete(User $user, SalePayment $salePayment): bool
    {
        return $user->can('Delete:SalePayment') && $this->canSeeRecord($user, $salePayment);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SalePayment');
    }

    public function restore(User $user, SalePayment $salePayment): bool
    {
        return $user->can('Restore:SalePayment') && $this->canSeeRecord($user, $salePayment);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SalePayment');
    }

    public function forceDelete(User $user, SalePayment $salePayment): bool
    {
        return $user->can('ForceDelete:SalePayment') && $this->canSeeRecord($user, $salePayment);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SalePayment');
    }

    public function replicate(User $user, SalePayment $salePayment): bool
    {
        return $user->can('Replicate:SalePayment') && $this->canSeeRecord($user, $salePayment);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SalePayment');
    }
}
