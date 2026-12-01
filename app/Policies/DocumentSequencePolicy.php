<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DocumentSequence;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class DocumentSequencePolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:DocumentSequence');
    }

    public function view(User $user, DocumentSequence $documentSequence): bool
    {
        return $user->can('View:DocumentSequence') && $this->canSeeRecord($user, $documentSequence);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:DocumentSequence');
    }

    public function update(User $user, DocumentSequence $documentSequence): bool
    {
        return $user->can('Update:DocumentSequence') && $this->canSeeRecord($user, $documentSequence);
    }

    public function delete(User $user, DocumentSequence $documentSequence): bool
    {
        return $user->can('Delete:DocumentSequence') && $this->canSeeRecord($user, $documentSequence);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:DocumentSequence');
    }

    public function restore(User $user, DocumentSequence $documentSequence): bool
    {
        return $user->can('Restore:DocumentSequence') && $this->canSeeRecord($user, $documentSequence);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:DocumentSequence');
    }

    public function forceDelete(User $user, DocumentSequence $documentSequence): bool
    {
        return $user->can('ForceDelete:DocumentSequence') && $this->canSeeRecord($user, $documentSequence);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:DocumentSequence');
    }

    public function replicate(User $user, DocumentSequence $documentSequence): bool
    {
        return $user->can('Replicate:DocumentSequence') && $this->canSeeRecord($user, $documentSequence);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:DocumentSequence');
    }
}
