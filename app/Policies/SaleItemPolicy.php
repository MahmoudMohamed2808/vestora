<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SaleItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SaleItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SaleItem');
    }

    public function view(User $user, SaleItem $saleItem): bool
    {
        return $user->can('View:SaleItem') && $this->canSeeRecord($user, $saleItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SaleItem');
    }

    public function update(User $user, SaleItem $saleItem): bool
    {
        return $user->can('Update:SaleItem') && $this->canSeeRecord($user, $saleItem);
    }

    public function delete(User $user, SaleItem $saleItem): bool
    {
        return $user->can('Delete:SaleItem') && $this->canSeeRecord($user, $saleItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SaleItem');
    }

    public function restore(User $user, SaleItem $saleItem): bool
    {
        return $user->can('Restore:SaleItem') && $this->canSeeRecord($user, $saleItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SaleItem');
    }

    public function forceDelete(User $user, SaleItem $saleItem): bool
    {
        return $user->can('ForceDelete:SaleItem') && $this->canSeeRecord($user, $saleItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SaleItem');
    }

    public function replicate(User $user, SaleItem $saleItem): bool
    {
        return $user->can('Replicate:SaleItem') && $this->canSeeRecord($user, $saleItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SaleItem');
    }

    public function viewCost(User $user, SaleItem $saleItem): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $saleItem);
    }

    public function viewMargin(User $user, SaleItem $saleItem): bool
    {
        return $user->can('view-margin') && $this->canSeeRecord($user, $saleItem);
    }
}
