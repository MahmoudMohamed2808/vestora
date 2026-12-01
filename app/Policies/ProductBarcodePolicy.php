<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProductBarcode;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductBarcodePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:ProductBarcode');
    }

    public function view(User $user, ProductBarcode $productBarcode): bool
    {
        return $user->can('View:ProductBarcode') && $this->canSeeRecord($user, $productBarcode);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:ProductBarcode');
    }

    public function update(User $user, ProductBarcode $productBarcode): bool
    {
        return $user->can('Update:ProductBarcode') && $this->canSeeRecord($user, $productBarcode);
    }

    public function delete(User $user, ProductBarcode $productBarcode): bool
    {
        return $user->can('Delete:ProductBarcode') && $this->canSeeRecord($user, $productBarcode);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:ProductBarcode');
    }

    public function restore(User $user, ProductBarcode $productBarcode): bool
    {
        return $user->can('Restore:ProductBarcode') && $this->canSeeRecord($user, $productBarcode);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:ProductBarcode');
    }

    public function forceDelete(User $user, ProductBarcode $productBarcode): bool
    {
        return $user->can('ForceDelete:ProductBarcode') && $this->canSeeRecord($user, $productBarcode);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:ProductBarcode');
    }

    public function replicate(User $user, ProductBarcode $productBarcode): bool
    {
        return $user->can('Replicate:ProductBarcode') && $this->canSeeRecord($user, $productBarcode);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:ProductBarcode');
    }
}
