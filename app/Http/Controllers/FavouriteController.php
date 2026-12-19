<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PresentsListings;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FavouriteController extends Controller
{
    use PresentsListings;

    /**
     * The Saved page: listings the user saved, most recently saved first.
     * Soft-deleted listings drop out on their own (SoftDeletes applies to
     * the relation too) and come back if the owner restores them.
     */
    public function index(Request $request)
    {
        return inertia('Favourite/Index', [
            'listings' => $request->user()->favourites()
                // A saved listing that is now a draft, taken down, or from a
                // suspended owner is hidden until it is back on the site.
                ->visible()
                ->with('images')
                ->orderByPivot('created_at', 'desc')
                ->orderByDesc('listings.id')
                ->paginate(9)
                ->through(fn (Listing $listing) => [
                    ...$this->withPermissions($listing, $request),
                    'is_favourite' => true,
                ]),
        ]);
    }

    public function store(Request $request, Listing $listing)
    {
        Gate::authorize('favourite', $listing);
        // Also covers a suspended owner, which the policy doesn't check (it
        // runs for every card on a page, and this needs a query).
        abort_unless($listing->isVisible(), 403);

        // "Without detaching": saving twice (a double click) is harmless,
        // and the unique index means there can never be two rows.
        $request->user()->favourites()->syncWithoutDetaching([$listing->id]);

        return back();
    }

    public function destroy(Request $request, Listing $listing)
    {
        // No policy check needed: this only ever removes the user's own row.
        $request->user()->favourites()->detach($listing->id);

        return back();
    }
}
