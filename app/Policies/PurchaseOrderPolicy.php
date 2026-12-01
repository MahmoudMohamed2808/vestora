<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class PurchaseOrderPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PurchaseOrder');
    }

    public function view(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('View:PurchaseOrder') && $this->canSeeRecord($user, $purchaseOrder);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PurchaseOrder');
    }

    public function update(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('Update:PurchaseOrder') && $this->canSeeRecord($user, $purchaseOrder);
    }

    public function delete(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('Delete:PurchaseOrder') && $this->canSeeRecord($user, $purchaseOrder);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:PurchaseOrder');
    }

    public function restore(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('Restore:PurchaseOrder') && $this->canSeeRecord($user, $purchaseOrder);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:PurchaseOrder');
    }

    public function forceDelete(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('ForceDelete:PurchaseOrder') && $this->canSeeRecord($user, $purchaseOrder);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:PurchaseOrder');
    }

    public function replicate(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('Replicate:PurchaseOrder') && $this->canSeeRecord($user, $purchaseOrder);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:PurchaseOrder');
    }

    public function approve(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('approve-purchase-order') && $this->canSeeRecord($user, $purchaseOrder);
    }

    public function viewCost(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $purchaseOrder);
    }

    public function quickPurchase(User $user): bool
    {
        return $user->can('quick-purchase');
    }
}
