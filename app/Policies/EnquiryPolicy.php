<?php

namespace App\Policies;

use App\Models\Enquiry;
use App\Models\User;

/**
 * Only the owner of the listing an enquiry is about can read it or mark it
 * read. (Who may send one is ListingPolicy::enquire.)
 */
class EnquiryPolicy
{
    public function update(User $user, Enquiry $enquiry): bool
    {
        return $user->id === $enquiry->listing->user_id;
    }
}
