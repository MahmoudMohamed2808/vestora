<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomerPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Customer');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->can('View:Customer') && $this->canSeeRecord($user, $customer);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Customer');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can('Update:Customer') && $this->canSeeRecord($user, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->can('Delete:Customer') && $this->canSeeRecord($user, $customer);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Customer');
    }

    public function restore(User $user, Customer $customer): bool
    {
        return $user->can('Restore:Customer') && $this->canSeeRecord($user, $customer);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Customer');
    }

    public function forceDelete(User $user, Customer $customer): bool
    {
        return $user->can('ForceDelete:Customer') && $this->canSeeRecord($user, $customer);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Customer');
    }

    public function replicate(User $user, Customer $customer): bool
    {
        return $user->can('Replicate:Customer') && $this->canSeeRecord($user, $customer);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Customer');
    }
}
