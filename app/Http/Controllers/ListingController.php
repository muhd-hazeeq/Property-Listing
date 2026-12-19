<?php

namespace App\Http\Controllers;

use App\Enums\ListingType;
use App\Http\Controllers\Concerns\PresentsListings;
use App\Http\Requests\ListingRequest;
use App\Models\Listing;
use App\Models\SavedSearch;
use App\Support\LinkPreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ListingController extends Controller
{
    use PresentsListings;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, string $listingType)
    {
        // From the route (/buy or /rent), never from the query string.
        $type = ListingType::from($listingType);

        $filters = $request->only([
            'q', 'sort', 'property_type', 'state',
            'price_from', 'price_to', 'beds', 'baths', 'area_from', 'area_to', 'city',
        ]);

        // ?view=map shows the results as pins instead of a grid.
        $view = $request->query('view') === 'map' ? 'map' : 'grid';

        // Every listing matching the filters, before sorting and paging.
        $matching = Listing::query()->matching($type, $filters);

        // For the "Save this search" button: is there anything to save, and
        // has this user saved it already?
        $savable = SavedSearch::cleanFilters($filters);

        return inertia(
            'Listing/Index',
            [
                'listingType' => $type->value,
                'view' => $view,
                'canSaveSearch' => $savable !== [],
                'searchIsSaved' => $savable !== [] && ($request->user()?->savedSearches()
                    ->where('listing_type', $type)
                    ->get()
                    ->contains(fn (SavedSearch $search) => $search->filters == $savable) ?? false),
                // Sent back so the filter form shows what is in the URL.
                // (object) so "no filters" is sent as {} rather than [].
                'filters' => (object) $filters,
                // The map gets all matching listings that have a pin (up to
                // 500), not just one page, with only what the pins need.
                'mapListings' => $view === 'map'
                    ? (clone $matching)
                        ->whereNotNull('latitude')
                        ->latest('published_at')
                        ->limit(500)
                        ->get(['id', 'title', 'price', 'listing_type', 'latitude', 'longitude'])
                    : null,
                'listings' => (clone $matching)
                    ->sortBy($filters['sort'] ?? null)
                    ->with('images')
                    ->withFavouriteFlag($request->user())
                    ->paginate(9)
                    // Keep the filters in the page links (?city=X&page=2).
                    ->withQueryString()
                    ->through(fn (Listing $listing) => $this->withPermissions($listing, $request)),
            ]
        )->withViewData('preview', LinkPreview::forSearch($type));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Gate::authorize('create', Listing::class);

        return inertia('Listing/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ListingRequest $request)
    {
        // ListingRequest has already checked permission and validated input.
        // Creating through the relationship sets user_id to the logged-in user.
        $listing = $request->user()->listings()->make($request->validated());

        // The form has "Publish listing" and "Save as draft" buttons.
        // published_at isn't fillable, so it can only be set here.
        $wantsToPublish = $request->boolean('publish', true);
        // Publishing needs a confirmed email. Keep the work as a draft rather
        // than refusing the form.
        $publish = $wantsToPublish && $request->user()->hasVerifiedEmail();
        $listing->published_at = $publish ? now() : null;
        $listing->save();

        // Show the new listing, with a nudge towards the next step.
        return redirect()->route('listing.show', $listing)->with('success', match (true) {
            $publish => 'Listing was published! Add some photos to make it stand out.',
            $wantsToPublish => 'Saved as a draft. Confirm your email, then publish it from this page.',
            default => 'Draft saved. Only you can see it: add photos, then publish when it is ready. Find it again under My listings → Drafts.',
        });
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Listing $listing)
    {
        // A draft looks like it doesn't exist (404) to anyone but its
        // owner, rather than "forbidden", which would reveal that it does.
        abort_unless(Gate::allows('view', $listing), 404);

        return inertia(
            'Listing/Show',
            [
                'listing' => $this->withPermissions(
                    $listing->load('images')->loadExists(['favouritedBy as is_favourite' => fn ($q) => $q->whereKey($request->user()?->id)]),
                    $request,
                ),
                // For the contact box: the owner sees how many enquiries
                // came in, anyone else when they last sent one (if ever).
                'enquiries' => fn () => match (true) {
                    $request->user()?->id === $listing->user_id => [
                        'received' => $listing->enquiries()->count(),
                    ],
                    $request->user() !== null => [
                        'lastSentAt' => $listing->enquiries()
                            ->where('sender_id', $request->user()->id)
                            ->latest()
                            ->value('created_at'),
                    ],
                    default => null,
                },
            ]
        )
            // For the HTML page around the app, not for Vue.
            ->withViewData('preview', LinkPreview::forListing($listing));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Listing $listing)
    {
        Gate::authorize('update', $listing);

        return inertia(
            'Listing/Edit',
            [
                'listing' => $listing,
            ]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ListingRequest $request, Listing $listing)
    {
        $listing->update($request->validated());

        return redirect()->route('listing.show', $listing)->with('success', 'Listing was updated!');
    }

    /**
     * Soft delete: the listing disappears from the site but can be restored
     * from My listings.
     */
    public function destroy(Listing $listing)
    {
        Gate::authorize('delete', $listing);

        $listing->delete();

        return redirect()->back()->with('success', 'Listing was deleted. You can restore it from My listings.');
    }

    /**
     * Undo a soft delete. The route uses withTrashed() so that a deleted
     * listing can be found by route model binding at all.
     */
    public function restore(Listing $listing)
    {
        Gate::authorize('restore', $listing);
        abort_unless($listing->trashed(), 404);

        $listing->restore();

        return redirect()->back()->with('success', 'Listing was restored!');
    }

    /**
     * Permanently delete a listing that is already in the deleted list,
     * together with its images.
     */
    public function forceDestroy(Listing $listing)
    {
        Gate::authorize('forceDelete', $listing);
        abort_unless($listing->trashed(), 404);

        $listing->forceDelete();

        return redirect()->back()->with('success', 'Listing was permanently deleted.');
    }
}
