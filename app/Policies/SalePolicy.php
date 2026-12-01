<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SalePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Sale');
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->can('View:Sale') && $this->canSeeRecord($user, $sale);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Sale');
    }

    public function update(User $user, Sale $sale): bool
    {
        return $user->can('Update:Sale') && $this->canSeeRecord($user, $sale);
    }

    public function delete(User $user, Sale $sale): bool
    {
        return $user->can('Delete:Sale') && $this->canSeeRecord($user, $sale);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Sale');
    }

    public function restore(User $user, Sale $sale): bool
    {
        return $user->can('Restore:Sale') && $this->canSeeRecord($user, $sale);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Sale');
    }

    public function forceDelete(User $user, Sale $sale): bool
    {
        return $user->can('ForceDelete:Sale') && $this->canSeeRecord($user, $sale);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Sale');
    }

    public function replicate(User $user, Sale $sale): bool
    {
        return $user->can('Replicate:Sale') && $this->canSeeRecord($user, $sale);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Sale');
    }

    public function cancel(User $user, Sale $sale): bool
    {
        return $user->can('cancel-sale') && $this->canSeeRecord($user, $sale);
    }

    public function viewCost(User $user, Sale $sale): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $sale);
    }

    public function viewMargin(User $user, Sale $sale): bool
    {
        return $user->can('view-margin') && $this->canSeeRecord($user, $sale);
    }

    public function applyDiscount(User $user, Sale $sale): bool
    {
        return $user->can('apply-discount') && $this->canSeeRecord($user, $sale);
    }

    public function approveDiscount(User $user, Sale $sale): bool
    {
        return $user->can('approve-discount') && $this->canSeeRecord($user, $sale);
    }

    public function overrideNegativeStock(User $user, Sale $sale): bool
    {
        return $user->can('override-negative-stock') && $this->canSeeRecord($user, $sale);
    }
}
