<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SaleReturnItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SaleReturnItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SaleReturnItem');
    }

    public function view(User $user, SaleReturnItem $saleReturnItem): bool
    {
        return $user->can('View:SaleReturnItem') && $this->canSeeRecord($user, $saleReturnItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SaleReturnItem');
    }

    public function update(User $user, SaleReturnItem $saleReturnItem): bool
    {
        return $user->can('Update:SaleReturnItem') && $this->canSeeRecord($user, $saleReturnItem);
    }

    public function delete(User $user, SaleReturnItem $saleReturnItem): bool
    {
        return $user->can('Delete:SaleReturnItem') && $this->canSeeRecord($user, $saleReturnItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SaleReturnItem');
    }

    public function restore(User $user, SaleReturnItem $saleReturnItem): bool
    {
        return $user->can('Restore:SaleReturnItem') && $this->canSeeRecord($user, $saleReturnItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SaleReturnItem');
    }

    public function forceDelete(User $user, SaleReturnItem $saleReturnItem): bool
    {
        return $user->can('ForceDelete:SaleReturnItem') && $this->canSeeRecord($user, $saleReturnItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SaleReturnItem');
    }

    public function replicate(User $user, SaleReturnItem $saleReturnItem): bool
    {
        return $user->can('Replicate:SaleReturnItem') && $this->canSeeRecord($user, $saleReturnItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SaleReturnItem');
    }
}
