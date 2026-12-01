<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Policies\Concerns\ChecksBranchVisibility;
use Illuminate\Auth\Access\HandlesAuthorization;

class NewsletterSubscriberPolicy
{
    use ChecksBranchVisibility, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:NewsletterSubscriber');
    }

    public function view(User $user, NewsletterSubscriber $newsletterSubscriber): bool
    {
        return $user->can('View:NewsletterSubscriber') && $this->canSeeRecord($user, $newsletterSubscriber);
    }

    public function create(User $user): bool
    {
        return $user->can('Create:NewsletterSubscriber');
    }

    public function update(User $user, NewsletterSubscriber $newsletterSubscriber): bool
    {
        return $user->can('Update:NewsletterSubscriber') && $this->canSeeRecord($user, $newsletterSubscriber);
    }

    public function delete(User $user, NewsletterSubscriber $newsletterSubscriber): bool
    {
        return $user->can('Delete:NewsletterSubscriber') && $this->canSeeRecord($user, $newsletterSubscriber);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:NewsletterSubscriber');
    }

    public function restore(User $user, NewsletterSubscriber $newsletterSubscriber): bool
    {
        return $user->can('Restore:NewsletterSubscriber') && $this->canSeeRecord($user, $newsletterSubscriber);
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('RestoreAny:NewsletterSubscriber');
    }

    public function forceDelete(User $user, NewsletterSubscriber $newsletterSubscriber): bool
    {
        return $user->can('ForceDelete:NewsletterSubscriber') && $this->canSeeRecord($user, $newsletterSubscriber);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('ForceDeleteAny:NewsletterSubscriber');
    }

    public function replicate(User $user, NewsletterSubscriber $newsletterSubscriber): bool
    {
        return $user->can('Replicate:NewsletterSubscriber') && $this->canSeeRecord($user, $newsletterSubscriber);
    }

    public function reorder(User $user): bool
    {
        return $user->can('Reorder:NewsletterSubscriber');
    }
}
