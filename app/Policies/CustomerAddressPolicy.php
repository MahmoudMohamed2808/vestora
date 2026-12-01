<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CustomerAddress;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomerAddressPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CustomerAddress');
    }

    public function view(User $user, CustomerAddress $customerAddress): bool
    {
        return $user->can('View:CustomerAddress') && $this->canSeeRecord($user, $customerAddress);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:CustomerAddress');
    }

    public function update(User $user, CustomerAddress $customerAddress): bool
    {
        return $user->can('Update:CustomerAddress') && $this->canSeeRecord($user, $customerAddress);
    }

    public function delete(User $user, CustomerAddress $customerAddress): bool
    {
        return $user->can('Delete:CustomerAddress') && $this->canSeeRecord($user, $customerAddress);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:CustomerAddress');
    }

    public function restore(User $user, CustomerAddress $customerAddress): bool
    {
        return $user->can('Restore:CustomerAddress') && $this->canSeeRecord($user, $customerAddress);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:CustomerAddress');
    }

    public function forceDelete(User $user, CustomerAddress $customerAddress): bool
    {
        return $user->can('ForceDelete:CustomerAddress') && $this->canSeeRecord($user, $customerAddress);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:CustomerAddress');
    }

    public function replicate(User $user, CustomerAddress $customerAddress): bool
    {
        return $user->can('Replicate:CustomerAddress') && $this->canSeeRecord($user, $customerAddress);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:CustomerAddress');
    }
}
