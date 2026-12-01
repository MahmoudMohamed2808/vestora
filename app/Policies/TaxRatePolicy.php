<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TaxRate;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class TaxRatePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:TaxRate');
    }

    public function view(User $user, TaxRate $taxRate): bool
    {
        return $user->can('View:TaxRate') && $this->canSeeRecord($user, $taxRate);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:TaxRate');
    }

    public function update(User $user, TaxRate $taxRate): bool
    {
        return $user->can('Update:TaxRate') && $this->canSeeRecord($user, $taxRate);
    }

    public function delete(User $user, TaxRate $taxRate): bool
    {
        return $user->can('Delete:TaxRate') && $this->canSeeRecord($user, $taxRate);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:TaxRate');
    }

    public function restore(User $user, TaxRate $taxRate): bool
    {
        return $user->can('Restore:TaxRate') && $this->canSeeRecord($user, $taxRate);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:TaxRate');
    }

    public function forceDelete(User $user, TaxRate $taxRate): bool
    {
        return $user->can('ForceDelete:TaxRate') && $this->canSeeRecord($user, $taxRate);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:TaxRate');
    }

    public function replicate(User $user, TaxRate $taxRate): bool
    {
        return $user->can('Replicate:TaxRate') && $this->canSeeRecord($user, $taxRate);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:TaxRate');
    }
}
