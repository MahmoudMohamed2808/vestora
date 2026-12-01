<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:User');
    }

    public function view(User $user, User $record): bool
    {
        return $user->can('View:User') && $this->canSeeRecord($user, $record);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:User');
    }

    public function update(User $user, User $record): bool
    {
        return $user->can('Update:User') && $this->canSeeRecord($user, $record);
    }

    public function delete(User $user, User $record): bool
    {
        return $user->can('Delete:User') && $this->canSeeRecord($user, $record);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:User');
    }

    public function restore(User $user, User $record): bool
    {
        return $user->can('Restore:User') && $this->canSeeRecord($user, $record);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:User');
    }

    public function forceDelete(User $user, User $record): bool
    {
        return $user->can('ForceDelete:User') && $this->canSeeRecord($user, $record);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:User');
    }

    public function replicate(User $user, User $record): bool
    {
        return $user->can('Replicate:User') && $this->canSeeRecord($user, $record);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:User');
    }
}