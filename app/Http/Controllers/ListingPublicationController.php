<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Support\Facades\Gate;

/**
 * Publishing a draft (POST) and turning a live listing back into a draft
 * (DELETE). A separate controller keeps ListingController to the usual
 * resource actions.
 */
class ListingPublicationController extends Controller
{
    public function store(Listing $listing)
    {
        Gate::authorize('update', $listing);

        if ($listing->removed_at !== null) {
            return $this->takenDown();
        }

        if (! $listing->isPublished()) {
            $listing->forceFill(['published_at' => now()])->save();
        }

        return back()->with('success', 'Listing is live! Everyone can see it now.');
    }

    public function destroy(Listing $listing)
    {
        Gate::authorize('update', $listing);

        if ($listing->removed_at !== null) {
            return $this->takenDown();
        }

        // Also forget "sold": publishing it again is a fresh start.
        $listing->forceFill(['published_at' => null, 'closed_at' => null])->save();

        return back()->with('success', 'Listing was unpublished. It is a draft again, only visible to you.');
    }

    private function takenDown()
    {
        return back()->with('error', 'This listing was taken down. Only an admin can put it back.');
    }
}
