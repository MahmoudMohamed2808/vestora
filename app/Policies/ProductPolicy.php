<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Product');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->can('View:Product') && $this->canSeeRecord($user, $product);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Product');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->can('Update:Product') && $this->canSeeRecord($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->can('Delete:Product') && $this->canSeeRecord($user, $product);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Product');
    }

    public function restore(User $user, Product $product): bool
    {
        return $user->can('Restore:Product') && $this->canSeeRecord($user, $product);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Product');
    }

    public function forceDelete(User $user, Product $product): bool
    {
        return $user->can('ForceDelete:Product') && $this->canSeeRecord($user, $product);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Product');
    }

    public function replicate(User $user, Product $product): bool
    {
        return $user->can('Replicate:Product') && $this->canSeeRecord($user, $product);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Product');
    }

    public function viewCost(User $user, Product $product): bool
    {
        return $user->can('view-cost') && $this->canSeeRecord($user, $product);
    }
}
