<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\GoodsReceipt;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class GoodsReceiptPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:GoodsReceipt');
    }

    public function view(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('View:GoodsReceipt') && $this->canSeeRecord($user, $goodsReceipt);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:GoodsReceipt');
    }

    public function update(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('Update:GoodsReceipt') && $this->canSeeRecord($user, $goodsReceipt);
    }

    public function delete(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('Delete:GoodsReceipt') && $this->canSeeRecord($user, $goodsReceipt);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:GoodsReceipt');
    }

    public function restore(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('Restore:GoodsReceipt') && $this->canSeeRecord($user, $goodsReceipt);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:GoodsReceipt');
    }

    public function forceDelete(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('ForceDelete:GoodsReceipt') && $this->canSeeRecord($user, $goodsReceipt);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:GoodsReceipt');
    }

    public function replicate(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('Replicate:GoodsReceipt') && $this->canSeeRecord($user, $goodsReceipt);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:GoodsReceipt');
    }

    public function post(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('post-goods-receipt') && $this->canSeeRecord($user, $goodsReceipt);
    }

    public function viewCost(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $goodsReceipt);
    }
}
