<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProductVariant;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductVariantPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:ProductVariant');
    }

    public function view(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('View:ProductVariant') && $this->canSeeRecord($user, $productVariant);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:ProductVariant');
    }

    public function update(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('Update:ProductVariant') && $this->canSeeRecord($user, $productVariant);
    }

    public function delete(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('Delete:ProductVariant') && $this->canSeeRecord($user, $productVariant);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:ProductVariant');
    }

    public function restore(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('Restore:ProductVariant') && $this->canSeeRecord($user, $productVariant);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:ProductVariant');
    }

    public function forceDelete(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('ForceDelete:ProductVariant') && $this->canSeeRecord($user, $productVariant);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:ProductVariant');
    }

    public function replicate(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('Replicate:ProductVariant') && $this->canSeeRecord($user, $productVariant);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:ProductVariant');
    }

    public function viewCost(User $user, ProductVariant $productVariant): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $productVariant);
    }
}
