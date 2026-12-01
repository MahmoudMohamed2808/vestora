<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Size;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SizePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Size');
    }

    public function view(User $user, Size $size): bool
    {
        return $user->can('View:Size') && $this->canSeeRecord($user, $size);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Size');
    }

    public function update(User $user, Size $size): bool
    {
        return $user->can('Update:Size') && $this->canSeeRecord($user, $size);
    }

    public function delete(User $user, Size $size): bool
    {
        return $user->can('Delete:Size') && $this->canSeeRecord($user, $size);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Size');
    }

    public function restore(User $user, Size $size): bool
    {
        return $user->can('Restore:Size') && $this->canSeeRecord($user, $size);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Size');
    }

    public function forceDelete(User $user, Size $size): bool
    {
        return $user->can('ForceDelete:Size') && $this->canSeeRecord($user, $size);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Size');
    }

    public function replicate(User $user, Size $size): bool
    {
        return $user->can('Replicate:Size') && $this->canSeeRecord($user, $size);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Size');
    }
}
