<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ExpensePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Expense');
    }

    public function view(User $user, Expense $expense): bool
    {
        return $user->can('View:Expense') && $this->canSeeRecord($user, $expense);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Expense');
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->can('Update:Expense') && $this->canSeeRecord($user, $expense);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->can('Delete:Expense') && $this->canSeeRecord($user, $expense);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Expense');
    }

    public function restore(User $user, Expense $expense): bool
    {
        return $user->can('Restore:Expense') && $this->canSeeRecord($user, $expense);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Expense');
    }

    public function forceDelete(User $user, Expense $expense): bool
    {
        return $user->can('ForceDelete:Expense') && $this->canSeeRecord($user, $expense);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Expense');
    }

    public function replicate(User $user, Expense $expense): bool
    {
        return $user->can('Replicate:Expense') && $this->canSeeRecord($user, $expense);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Expense');
    }
}
