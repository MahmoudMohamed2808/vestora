<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\GoodsReceiptItem;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class GoodsReceiptItemPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:GoodsReceiptItem');
    }

    public function view(User $user, GoodsReceiptItem $goodsReceiptItem): bool
    {
        return $user->can('View:GoodsReceiptItem') && $this->canSeeRecord($user, $goodsReceiptItem);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:GoodsReceiptItem');
    }

    public function update(User $user, GoodsReceiptItem $goodsReceiptItem): bool
    {
        return $user->can('Update:GoodsReceiptItem') && $this->canSeeRecord($user, $goodsReceiptItem);
    }

    public function delete(User $user, GoodsReceiptItem $goodsReceiptItem): bool
    {
        return $user->can('Delete:GoodsReceiptItem') && $this->canSeeRecord($user, $goodsReceiptItem);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:GoodsReceiptItem');
    }

    public function restore(User $user, GoodsReceiptItem $goodsReceiptItem): bool
    {
        return $user->can('Restore:GoodsReceiptItem') && $this->canSeeRecord($user, $goodsReceiptItem);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:GoodsReceiptItem');
    }

    public function forceDelete(User $user, GoodsReceiptItem $goodsReceiptItem): bool
    {
        return $user->can('ForceDelete:GoodsReceiptItem') && $this->canSeeRecord($user, $goodsReceiptItem);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:GoodsReceiptItem');
    }

    public function replicate(User $user, GoodsReceiptItem $goodsReceiptItem): bool
    {
        return $user->can('Replicate:GoodsReceiptItem') && $this->canSeeRecord($user, $goodsReceiptItem);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:GoodsReceiptItem');
    }

    public function viewCost(User $user, GoodsReceiptItem $goodsReceiptItem): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $goodsReceiptItem);
    }
}
