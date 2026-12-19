<?php

namespace App\Http\Controllers;

use App\Enums\ListingType;
use App\Models\Listing;
use Illuminate\Support\Facades\Gate;

/**
 * Marking a listing as sold or rented (POST) and putting it back on the
 * market (DELETE). A closed listing leaves Buy/Rent, but its page stays, so
 * shared links and people who saved it see what happened.
 */
class ListingClosureController extends Controller
{
    public function store(Listing $listing)
    {
        Gate::authorize('update', $listing);
        // A draft or a taken-down listing isn't on the market to begin with.
        abort_unless($listing->isLive(), 403);

        if (! $listing->isClosed()) {
            $listing->forceFill(['closed_at' => now()])->save();
        }

        $status = $listing->listing_type === ListingType::Rent ? 'rented' : 'sold';

        return back()->with('success', "Marked as {$status}. It no longer appears in search results.");
    }

    public function destroy(Listing $listing)
    {
        Gate::authorize('update', $listing);
        abort_unless($listing->isLive(), 403);

        // published_at stays the same, so this can't be used to jump back to
        // the top of "Newest".
        $listing->forceFill(['closed_at' => null])->save();

        return back()->with('success', 'Back on the market! It appears in search results again.');
    }
}
