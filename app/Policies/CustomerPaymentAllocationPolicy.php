<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CustomerPaymentAllocation;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomerPaymentAllocationPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CustomerPaymentAllocation');
    }

    public function view(User $user, CustomerPaymentAllocation $customerPaymentAllocation): bool
    {
        return $user->can('View:CustomerPaymentAllocation') && $this->canSeeRecord($user, $customerPaymentAllocation);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:CustomerPaymentAllocation');
    }

    public function update(User $user, CustomerPaymentAllocation $customerPaymentAllocation): bool
    {
        return $user->can('Update:CustomerPaymentAllocation') && $this->canSeeRecord($user, $customerPaymentAllocation);
    }

    public function delete(User $user, CustomerPaymentAllocation $customerPaymentAllocation): bool
    {
        return $user->can('Delete:CustomerPaymentAllocation') && $this->canSeeRecord($user, $customerPaymentAllocation);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:CustomerPaymentAllocation');
    }

    public function restore(User $user, CustomerPaymentAllocation $customerPaymentAllocation): bool
    {
        return $user->can('Restore:CustomerPaymentAllocation') && $this->canSeeRecord($user, $customerPaymentAllocation);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:CustomerPaymentAllocation');
    }

    public function forceDelete(User $user, CustomerPaymentAllocation $customerPaymentAllocation): bool
    {
        return $user->can('ForceDelete:CustomerPaymentAllocation') && $this->canSeeRecord($user, $customerPaymentAllocation);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:CustomerPaymentAllocation');
    }

    public function replicate(User $user, CustomerPaymentAllocation $customerPaymentAllocation): bool
    {
        return $user->can('Replicate:CustomerPaymentAllocation') && $this->canSeeRecord($user, $customerPaymentAllocation);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:CustomerPaymentAllocation');
    }
}
