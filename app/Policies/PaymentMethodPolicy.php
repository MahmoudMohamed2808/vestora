<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PaymentMethod;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentMethodPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PaymentMethod');
    }

    public function view(User $user, PaymentMethod $paymentMethod): bool
    {
        return $user->can('View:PaymentMethod') && $this->canSeeRecord($user, $paymentMethod);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PaymentMethod');
    }

    public function update(User $user, PaymentMethod $paymentMethod): bool
    {
        return $user->can('Update:PaymentMethod') && $this->canSeeRecord($user, $paymentMethod);
    }

    public function delete(User $user, PaymentMethod $paymentMethod): bool
    {
        return $user->can('Delete:PaymentMethod') && $this->canSeeRecord($user, $paymentMethod);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:PaymentMethod');
    }

    public function restore(User $user, PaymentMethod $paymentMethod): bool
    {
        return $user->can('Restore:PaymentMethod') && $this->canSeeRecord($user, $paymentMethod);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:PaymentMethod');
    }

    public function forceDelete(User $user, PaymentMethod $paymentMethod): bool
    {
        return $user->can('ForceDelete:PaymentMethod') && $this->canSeeRecord($user, $paymentMethod);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:PaymentMethod');
    }

    public function replicate(User $user, PaymentMethod $paymentMethod): bool
    {
        return $user->can('Replicate:PaymentMethod') && $this->canSeeRecord($user, $paymentMethod);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:PaymentMethod');
    }
}
