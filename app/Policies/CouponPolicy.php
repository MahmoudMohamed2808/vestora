<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Coupon;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class CouponPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Coupon');
    }

    public function view(User $user, Coupon $coupon): bool
    {
        return $user->can('View:Coupon') && $this->canSeeRecord($user, $coupon);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Coupon');
    }

    public function update(User $user, Coupon $coupon): bool
    {
        return $user->can('Update:Coupon') && $this->canSeeRecord($user, $coupon);
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        return $user->can('Delete:Coupon') && $this->canSeeRecord($user, $coupon);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Coupon');
    }

    public function restore(User $user, Coupon $coupon): bool
    {
        return $user->can('Restore:Coupon') && $this->canSeeRecord($user, $coupon);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:Coupon');
    }

    public function forceDelete(User $user, Coupon $coupon): bool
    {
        return $user->can('ForceDelete:Coupon') && $this->canSeeRecord($user, $coupon);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:Coupon');
    }

    public function replicate(User $user, Coupon $coupon): bool
    {
        return $user->can('Replicate:Coupon') && $this->canSeeRecord($user, $coupon);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:Coupon');
    }
}
