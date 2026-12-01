<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SaleShipment;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class SaleShipmentPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SaleShipment');
    }

    public function view(User $user, SaleShipment $saleShipment): bool
    {
        return $user->can('View:SaleShipment') && $this->canSeeRecord($user, $saleShipment);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SaleShipment');
    }

    public function update(User $user, SaleShipment $saleShipment): bool
    {
        return $user->can('Update:SaleShipment') && $this->canSeeRecord($user, $saleShipment);
    }

    public function delete(User $user, SaleShipment $saleShipment): bool
    {
        return $user->can('Delete:SaleShipment') && $this->canSeeRecord($user, $saleShipment);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:SaleShipment');
    }

    public function restore(User $user, SaleShipment $saleShipment): bool
    {
        return $user->can('Restore:SaleShipment') && $this->canSeeRecord($user, $saleShipment);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:SaleShipment');
    }

    public function forceDelete(User $user, SaleShipment $saleShipment): bool
    {
        return $user->can('ForceDelete:SaleShipment') && $this->canSeeRecord($user, $saleShipment);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:SaleShipment');
    }

    public function replicate(User $user, SaleShipment $saleShipment): bool
    {
        return $user->can('Replicate:SaleShipment') && $this->canSeeRecord($user, $saleShipment);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:SaleShipment');
    }
}
