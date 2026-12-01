<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SupplierPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Supplier');
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->can('View:Supplier') && $this->canSeeRecord($user, $supplier);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Supplier');
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->can('Update:Supplier') && $this->canSeeRecord($user, $supplier);
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->can('Delete:Supplier') && $this->canSeeRecord($user, $supplier);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Supplier');
    }

    public function restore(User $user, Supplier $supplier): bool
    {
        return $user->can('Restore:Supplier') && $this->canSeeRecord($user, $supplier);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Supplier');
    }

    public function forceDelete(User $user, Supplier $supplier): bool
    {
        return $user->can('ForceDelete:Supplier') && $this->canSeeRecord($user, $supplier);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Supplier');
    }

    public function replicate(User $user, Supplier $supplier): bool
    {
        return $user->can('Replicate:Supplier') && $this->canSeeRecord($user, $supplier);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Supplier');
    }
}
