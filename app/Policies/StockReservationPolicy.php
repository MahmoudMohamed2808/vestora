<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StockReservation;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockReservationPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StockReservation');
    }

    public function view(User $user, StockReservation $stockReservation): bool
    {
        return $user->can('View:StockReservation') && $this->canSeeRecord($user, $stockReservation);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StockReservation');
    }

    public function update(User $user, StockReservation $stockReservation): bool
    {
        return $user->can('Update:StockReservation') && $this->canSeeRecord($user, $stockReservation);
    }

    public function delete(User $user, StockReservation $stockReservation): bool
    {
        return $user->can('Delete:StockReservation') && $this->canSeeRecord($user, $stockReservation);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:StockReservation');
    }

    public function restore(User $user, StockReservation $stockReservation): bool
    {
        return $user->can('Restore:StockReservation') && $this->canSeeRecord($user, $stockReservation);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:StockReservation');
    }

    public function forceDelete(User $user, StockReservation $stockReservation): bool
    {
        return $user->can('ForceDelete:StockReservation') && $this->canSeeRecord($user, $stockReservation);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:StockReservation');
    }

    public function replicate(User $user, StockReservation $stockReservation): bool
    {
        return $user->can('Replicate:StockReservation') && $this->canSeeRecord($user, $stockReservation);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:StockReservation');
    }
}
