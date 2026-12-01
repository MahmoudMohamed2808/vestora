<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BackInStockRequest;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class BackInStockRequestPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:BackInStockRequest');
    }

    public function view(User $user, BackInStockRequest $backInStockRequest): bool
    {
        return $user->can('View:BackInStockRequest') && $this->canSeeRecord($user, $backInStockRequest);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:BackInStockRequest');
    }

    public function update(User $user, BackInStockRequest $backInStockRequest): bool
    {
        return $user->can('Update:BackInStockRequest') && $this->canSeeRecord($user, $backInStockRequest);
    }

    public function delete(User $user, BackInStockRequest $backInStockRequest): bool
    {
        return $user->can('Delete:BackInStockRequest') && $this->canSeeRecord($user, $backInStockRequest);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:BackInStockRequest');
    }

    public function restore(User $user, BackInStockRequest $backInStockRequest): bool
    {
        return $user->can('Restore:BackInStockRequest') && $this->canSeeRecord($user, $backInStockRequest);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:BackInStockRequest');
    }

    public function forceDelete(User $user, BackInStockRequest $backInStockRequest): bool
    {
        return $user->can('ForceDelete:BackInStockRequest') && $this->canSeeRecord($user, $backInStockRequest);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:BackInStockRequest');
    }

    public function replicate(User $user, BackInStockRequest $backInStockRequest): bool
    {
        return $user->can('Replicate:BackInStockRequest') && $this->canSeeRecord($user, $backInStockRequest);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:BackInStockRequest');
    }
}
