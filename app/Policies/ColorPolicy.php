<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Color;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ColorPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Color');
    }

    public function view(User $user, Color $color): bool
    {
        return $user->can('View:Color') && $this->canSeeRecord($user, $color);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Color');
    }

    public function update(User $user, Color $color): bool
    {
        return $user->can('Update:Color') && $this->canSeeRecord($user, $color);
    }

    public function delete(User $user, Color $color): bool
    {
        return $user->can('Delete:Color') && $this->canSeeRecord($user, $color);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Color');
    }

    public function restore(User $user, Color $color): bool
    {
        return $user->can('Restore:Color') && $this->canSeeRecord($user, $color);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Color');
    }

    public function forceDelete(User $user, Color $color): bool
    {
        return $user->can('ForceDelete:Color') && $this->canSeeRecord($user, $color);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Color');
    }

    public function replicate(User $user, Color $color): bool
    {
        return $user->can('Replicate:Color') && $this->canSeeRecord($user, $color);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Color');
    }
}
