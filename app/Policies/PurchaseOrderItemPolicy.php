<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class PurchaseOrderItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PurchaseOrderItem');
    }

    public function view(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        return $user->can('View:PurchaseOrderItem') && $this->canSeeRecord($user, $purchaseOrderItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PurchaseOrderItem');
    }

    public function update(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        return $user->can('Update:PurchaseOrderItem') && $this->canSeeRecord($user, $purchaseOrderItem);
    }

    public function delete(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        return $user->can('Delete:PurchaseOrderItem') && $this->canSeeRecord($user, $purchaseOrderItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:PurchaseOrderItem');
    }

    public function restore(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        return $user->can('Restore:PurchaseOrderItem') && $this->canSeeRecord($user, $purchaseOrderItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:PurchaseOrderItem');
    }

    public function forceDelete(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        return $user->can('ForceDelete:PurchaseOrderItem') && $this->canSeeRecord($user, $purchaseOrderItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:PurchaseOrderItem');
    }

    public function replicate(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        return $user->can('Replicate:PurchaseOrderItem') && $this->canSeeRecord($user, $purchaseOrderItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:PurchaseOrderItem');
    }

    public function viewCost(User $user, PurchaseOrderItem $purchaseOrderItem): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $purchaseOrderItem);
    }
}
