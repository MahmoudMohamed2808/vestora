<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ExpenseCategory;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ExpenseCategoryPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:ExpenseCategory');
    }

    public function view(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->can('View:ExpenseCategory') && $this->canSeeRecord($user, $expenseCategory);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:ExpenseCategory');
    }

    public function update(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->can('Update:ExpenseCategory') && $this->canSeeRecord($user, $expenseCategory);
    }

    public function delete(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->can('Delete:ExpenseCategory') && $this->canSeeRecord($user, $expenseCategory);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:ExpenseCategory');
    }

    public function restore(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->can('Restore:ExpenseCategory') && $this->canSeeRecord($user, $expenseCategory);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:ExpenseCategory');
    }

    public function forceDelete(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->can('ForceDelete:ExpenseCategory') && $this->canSeeRecord($user, $expenseCategory);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:ExpenseCategory');
    }

    public function replicate(User $user, ExpenseCategory $expenseCategory): bool
    {
        return $user->can('Replicate:ExpenseCategory') && $this->canSeeRecord($user, $expenseCategory);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:ExpenseCategory');
    }
}
