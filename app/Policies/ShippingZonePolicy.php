<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ShippingZone;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class ShippingZonePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:ShippingZone');
    }

    public function view(User $user, ShippingZone $shippingZone): bool
    {
        return $user->can('View:ShippingZone') && $this->canSeeRecord($user, $shippingZone);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:ShippingZone');
    }

    public function update(User $user, ShippingZone $shippingZone): bool
    {
        return $user->can('Update:ShippingZone') && $this->canSeeRecord($user, $shippingZone);
    }

    public function delete(User $user, ShippingZone $shippingZone): bool
    {
        return $user->can('Delete:ShippingZone') && $this->canSeeRecord($user, $shippingZone);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:ShippingZone');
    }

    public function restore(User $user, ShippingZone $shippingZone): bool
    {
        return $user->can('Restore:ShippingZone') && $this->canSeeRecord($user, $shippingZone);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:ShippingZone');
    }

    public function forceDelete(User $user, ShippingZone $shippingZone): bool
    {
        return $user->can('ForceDelete:ShippingZone') && $this->canSeeRecord($user, $shippingZone);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:ShippingZone');
    }

    public function replicate(User $user, ShippingZone $shippingZone): bool
    {
        return $user->can('Replicate:ShippingZone') && $this->canSeeRecord($user, $shippingZone);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:ShippingZone');
    }
}
