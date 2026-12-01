<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockTransferPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StockTransfer');
    }

    public function view(User $user, StockTransfer $stockTransfer): bool
    {
        return $user->can('View:StockTransfer') && $this->canSeeRecord($user, $stockTransfer);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StockTransfer');
    }

    public function update(User $user, StockTransfer $stockTransfer): bool
    {
        return $user->can('Update:StockTransfer') && $this->canSeeRecord($user, $stockTransfer);
    }

    public function delete(User $user, StockTransfer $stockTransfer): bool
    {
        return $user->can('Delete:StockTransfer') && $this->canSeeRecord($user, $stockTransfer);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:StockTransfer');
    }

    public function restore(User $user, StockTransfer $stockTransfer): bool
    {
        return $user->can('Restore:StockTransfer') && $this->canSeeRecord($user, $stockTransfer);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:StockTransfer');
    }

    public function forceDelete(User $user, StockTransfer $stockTransfer): bool
    {
        return $user->can('ForceDelete:StockTransfer') && $this->canSeeRecord($user, $stockTransfer);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:StockTransfer');
    }

    public function replicate(User $user, StockTransfer $stockTransfer): bool
    {
        return $user->can('Replicate:StockTransfer') && $this->canSeeRecord($user, $stockTransfer);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:StockTransfer');
    }

    public function approve(User $user, StockTransfer $stockTransfer): bool
    {
        return $user->can('approve-transfer') && $this->canSeeRecord($user, $stockTransfer);
    }
}
