<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StockTransferItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockTransferItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StockTransferItem');
    }

    public function view(User $user, StockTransferItem $stockTransferItem): bool
    {
        return $user->can('View:StockTransferItem') && $this->canSeeRecord($user, $stockTransferItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StockTransferItem');
    }

    public function update(User $user, StockTransferItem $stockTransferItem): bool
    {
        return $user->can('Update:StockTransferItem') && $this->canSeeRecord($user, $stockTransferItem);
    }

    public function delete(User $user, StockTransferItem $stockTransferItem): bool
    {
        return $user->can('Delete:StockTransferItem') && $this->canSeeRecord($user, $stockTransferItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:StockTransferItem');
    }

    public function restore(User $user, StockTransferItem $stockTransferItem): bool
    {
        return $user->can('Restore:StockTransferItem') && $this->canSeeRecord($user, $stockTransferItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:StockTransferItem');
    }

    public function forceDelete(User $user, StockTransferItem $stockTransferItem): bool
    {
        return $user->can('ForceDelete:StockTransferItem') && $this->canSeeRecord($user, $stockTransferItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:StockTransferItem');
    }

    public function replicate(User $user, StockTransferItem $stockTransferItem): bool
    {
        return $user->can('Replicate:StockTransferItem') && $this->canSeeRecord($user, $stockTransferItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:StockTransferItem');
    }
}
