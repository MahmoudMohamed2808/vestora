<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PurchaseRequest;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class PurchaseRequestPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PurchaseRequest');
    }

    public function view(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('View:PurchaseRequest') && $this->canSeeRecord($user, $purchaseRequest);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PurchaseRequest');
    }

    public function update(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Update:PurchaseRequest') && $this->canSeeRecord($user, $purchaseRequest);
    }

    public function delete(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Delete:PurchaseRequest') && $this->canSeeRecord($user, $purchaseRequest);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:PurchaseRequest');
    }

    public function restore(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Restore:PurchaseRequest') && $this->canSeeRecord($user, $purchaseRequest);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:PurchaseRequest');
    }

    public function forceDelete(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('ForceDelete:PurchaseRequest') && $this->canSeeRecord($user, $purchaseRequest);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:PurchaseRequest');
    }

    public function replicate(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Replicate:PurchaseRequest') && $this->canSeeRecord($user, $purchaseRequest);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:PurchaseRequest');
    }

    public function approve(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('approve-purchase-request') && $this->canSeeRecord($user, $purchaseRequest);
    }

    public function reject(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('approve-purchase-request') && $this->canSeeRecord($user, $purchaseRequest);
    }
}
