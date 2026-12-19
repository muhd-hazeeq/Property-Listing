<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

/**
 * Authorization rules for listings.
 *
 * Laravel finds this class automatically by naming convention
 * (App\Models\Listing -> App\Policies\ListingPolicy). A nullable ?User
 * parameter means guests are allowed to reach that check.
 */
class ListingPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    // Live listings are public; a draft only to its owner. One that was
    // taken down, or whose owner is suspended, also to admins.
    public function view(?User $user, Listing $listing): bool
    {
        return $user?->id === $listing->user_id
            || ($user && $this->moderate($user, $listing))
            || $listing->isVisible();
    }

    // Taking a listing down or putting it back. Drafts are private, so
    // admins can't even see them.
    public function moderate(User $user, Listing $listing): bool
    {
        return $user->is_admin && ($listing->isPublished() || $listing->removed_at !== null);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    public function restore(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    /**
     * Sending an enquiry: any logged-in user except the owner, and only
     * about a listing that is live (published, not soft-deleted) and not
     * sold or rented yet.
     */
    public function enquire(User $user, Listing $listing): bool
    {
        return $user->id !== $listing->user_id && $listing->isLive() && ! $listing->isClosed() && ! $listing->trashed();
    }

    // Saving to favourites: anyone logged in, except the owner, and only
    // live listings. Sold ones count, so they can still be un-saved.
    public function favourite(User $user, Listing $listing): bool
    {
        return $user->id !== $listing->user_id && $listing->isLive();
    }

    public function forceDelete(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }
}
