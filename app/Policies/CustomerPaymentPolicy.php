<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CustomerPayment;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomerPaymentPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CustomerPayment');
    }

    public function view(User $user, CustomerPayment $customerPayment): bool
    {
        return $user->can('View:CustomerPayment') && $this->canSeeRecord($user, $customerPayment);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:CustomerPayment');
    }

    public function update(User $user, CustomerPayment $customerPayment): bool
    {
        return $user->can('Update:CustomerPayment') && $this->canSeeRecord($user, $customerPayment);
    }

    public function delete(User $user, CustomerPayment $customerPayment): bool
    {
        return $user->can('Delete:CustomerPayment') && $this->canSeeRecord($user, $customerPayment);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:CustomerPayment');
    }

    public function restore(User $user, CustomerPayment $customerPayment): bool
    {
        return $user->can('Restore:CustomerPayment') && $this->canSeeRecord($user, $customerPayment);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:CustomerPayment');
    }

    public function forceDelete(User $user, CustomerPayment $customerPayment): bool
    {
        return $user->can('ForceDelete:CustomerPayment') && $this->canSeeRecord($user, $customerPayment);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:CustomerPayment');
    }

    public function replicate(User $user, CustomerPayment $customerPayment): bool
    {
        return $user->can('Replicate:CustomerPayment') && $this->canSeeRecord($user, $customerPayment);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:CustomerPayment');
    }
}
