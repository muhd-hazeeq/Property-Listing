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

    // Live listings are public; a draft only to its owner.
    public function view(?User $user, Listing $listing): bool
    {
        return $listing->isPublished() || $user?->id === $listing->user_id;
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
     * about a listing that is live (published, not soft-deleted).
     */
    public function enquire(User $user, Listing $listing): bool
    {
        return $user->id !== $listing->user_id && $listing->isPublished() && ! $listing->trashed();
    }

    // Saving to favourites: anyone logged in, except the owner, and only
    // live listings.
    public function favourite(User $user, Listing $listing): bool
    {
        return $user->id !== $listing->user_id && $listing->isPublished();
    }

    public function forceDelete(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }
}
