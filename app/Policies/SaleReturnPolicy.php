<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SaleReturn;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SaleReturnPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SaleReturn');
    }

    public function view(User $user, SaleReturn $saleReturn): bool
    {
        return $user->can('View:SaleReturn') && $this->canSeeRecord($user, $saleReturn);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SaleReturn');
    }

    public function update(User $user, SaleReturn $saleReturn): bool
    {
        return $user->can('Update:SaleReturn') && $this->canSeeRecord($user, $saleReturn);
    }

    public function delete(User $user, SaleReturn $saleReturn): bool
    {
        return $user->can('Delete:SaleReturn') && $this->canSeeRecord($user, $saleReturn);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SaleReturn');
    }

    public function restore(User $user, SaleReturn $saleReturn): bool
    {
        return $user->can('Restore:SaleReturn') && $this->canSeeRecord($user, $saleReturn);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SaleReturn');
    }

    public function forceDelete(User $user, SaleReturn $saleReturn): bool
    {
        return $user->can('ForceDelete:SaleReturn') && $this->canSeeRecord($user, $saleReturn);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SaleReturn');
    }

    public function replicate(User $user, SaleReturn $saleReturn): bool
    {
        return $user->can('Replicate:SaleReturn') && $this->canSeeRecord($user, $saleReturn);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SaleReturn');
    }

    public function approve(User $user, SaleReturn $saleReturn): bool
    {
        return $user->can('approve-sale-return') && $this->canSeeRecord($user, $saleReturn);
    }
}
