<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CustomerReceivable;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomerReceivablePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:CustomerReceivable');
    }

    public function view(User $user, CustomerReceivable $customerReceivable): bool
    {
        return $user->can('View:CustomerReceivable') && $this->canSeeRecord($user, $customerReceivable);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:CustomerReceivable');
    }

    public function update(User $user, CustomerReceivable $customerReceivable): bool
    {
        return $user->can('Update:CustomerReceivable') && $this->canSeeRecord($user, $customerReceivable);
    }

    public function delete(User $user, CustomerReceivable $customerReceivable): bool
    {
        return $user->can('Delete:CustomerReceivable') && $this->canSeeRecord($user, $customerReceivable);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:CustomerReceivable');
    }

    public function restore(User $user, CustomerReceivable $customerReceivable): bool
    {
        return $user->can('Restore:CustomerReceivable') && $this->canSeeRecord($user, $customerReceivable);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:CustomerReceivable');
    }

    public function forceDelete(User $user, CustomerReceivable $customerReceivable): bool
    {
        return $user->can('ForceDelete:CustomerReceivable') && $this->canSeeRecord($user, $customerReceivable);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:CustomerReceivable');
    }

    public function replicate(User $user, CustomerReceivable $customerReceivable): bool
    {
        return $user->can('Replicate:CustomerReceivable') && $this->canSeeRecord($user, $customerReceivable);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:CustomerReceivable');
    }
}
