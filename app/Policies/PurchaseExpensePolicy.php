<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PurchaseExpense;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class PurchaseExpensePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PurchaseExpense');
    }

    public function view(User $user, PurchaseExpense $purchaseExpense): bool
    {
        return $user->can('View:PurchaseExpense') && $this->canSeeRecord($user, $purchaseExpense);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PurchaseExpense');
    }

    public function update(User $user, PurchaseExpense $purchaseExpense): bool
    {
        return $user->can('Update:PurchaseExpense') && $this->canSeeRecord($user, $purchaseExpense);
    }

    public function delete(User $user, PurchaseExpense $purchaseExpense): bool
    {
        return $user->can('Delete:PurchaseExpense') && $this->canSeeRecord($user, $purchaseExpense);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:PurchaseExpense');
    }

    public function restore(User $user, PurchaseExpense $purchaseExpense): bool
    {
        return $user->can('Restore:PurchaseExpense') && $this->canSeeRecord($user, $purchaseExpense);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:PurchaseExpense');
    }

    public function forceDelete(User $user, PurchaseExpense $purchaseExpense): bool
    {
        return $user->can('ForceDelete:PurchaseExpense') && $this->canSeeRecord($user, $purchaseExpense);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:PurchaseExpense');
    }

    public function replicate(User $user, PurchaseExpense $purchaseExpense): bool
    {
        return $user->can('Replicate:PurchaseExpense') && $this->canSeeRecord($user, $purchaseExpense);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:PurchaseExpense');
    }
}
