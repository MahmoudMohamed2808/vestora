<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PurchaseRequestItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class PurchaseRequestItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PurchaseRequestItem');
    }

    public function view(User $user, PurchaseRequestItem $purchaseRequestItem): bool
    {
        return $user->can('View:PurchaseRequestItem') && $this->canSeeRecord($user, $purchaseRequestItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PurchaseRequestItem');
    }

    public function update(User $user, PurchaseRequestItem $purchaseRequestItem): bool
    {
        return $user->can('Update:PurchaseRequestItem') && $this->canSeeRecord($user, $purchaseRequestItem);
    }

    public function delete(User $user, PurchaseRequestItem $purchaseRequestItem): bool
    {
        return $user->can('Delete:PurchaseRequestItem') && $this->canSeeRecord($user, $purchaseRequestItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:PurchaseRequestItem');
    }

    public function restore(User $user, PurchaseRequestItem $purchaseRequestItem): bool
    {
        return $user->can('Restore:PurchaseRequestItem') && $this->canSeeRecord($user, $purchaseRequestItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:PurchaseRequestItem');
    }

    public function forceDelete(User $user, PurchaseRequestItem $purchaseRequestItem): bool
    {
        return $user->can('ForceDelete:PurchaseRequestItem') && $this->canSeeRecord($user, $purchaseRequestItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:PurchaseRequestItem');
    }

    public function replicate(User $user, PurchaseRequestItem $purchaseRequestItem): bool
    {
        return $user->can('Replicate:PurchaseRequestItem') && $this->canSeeRecord($user, $purchaseRequestItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:PurchaseRequestItem');
    }
}
