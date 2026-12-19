<?php

namespace App\Http\Controllers;

use App\Enums\ListingType;
use Illuminate\Http\Request;

/**
 * "My listings": the logged-in user's own listings plus a few totals, in
 * tabs: live (the default), ?tab=closed (sold or rented), ?tab=drafts, ?tab=deleted and ?tab=removed for
 * listings an admin took down.
 *
 * Everything is queried through $request->user()->listings(), so another
 * user's listings can never appear here, whatever is in the URL.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $listings = $request->user()->listings();

        // ?deleted=1 is the older link to the Deleted tab; it still works.
        $tab = $request->boolean('deleted') ? 'deleted' : $request->query('tab');
        $tab = in_array($tab, ['closed', 'drafts', 'deleted', 'removed'], true) ? $tab : 'live';

        // Soft-deleted rows are excluded from queries automatically;
        // onlyTrashed() asks for just those instead.
        $query = match ($tab) {
            'deleted' => (clone $listings)->onlyTrashed()->latest('deleted_at'),
            'drafts' => (clone $listings)->whereNull('published_at')->whereNull('removed_at')->latest(),
            'removed' => (clone $listings)->whereNotNull('removed_at')->latest('removed_at'),
            'closed' => (clone $listings)->published()->whereNotNull('closed_at')->latest('closed_at'),
            'live' => (clone $listings)->published()->available()->latest('published_at'),
        };

        return inertia('Dashboard', [
            'tab' => $tab,
            'showDeleted' => $tab === 'deleted',
            'stats' => [
                'listings' => (clone $listings)->count(),
                'drafts' => (clone $listings)->whereNull('published_at')->whereNull('removed_at')->count(),
                'removed' => (clone $listings)->whereNotNull('removed_at')->count(),
                'live' => (clone $listings)->published()->available()->count(),
                'closed' => (clone $listings)->published()->whereNotNull('closed_at')->count(),
                'without_images' => (clone $listings)->available()->doesntHave('images')->count(),
                // Sale prices and monthly rents are kept apart: adding them
                // together would give a meaningless number. Sold and rented
                // listings no longer count.
                'sale_value' => (int) (clone $listings)->available()->where('listing_type', ListingType::Sale)->sum('price'),
                'monthly_rent' => (int) (clone $listings)->available()->where('listing_type', ListingType::Rent)->sum('price'),
                'deleted' => (clone $listings)->onlyTrashed()->count(),
            ],
            'listings' => $query
                ->with('images')
                // Adds favourited_by_count: how many people saved it.
                ->withCount('favouritedBy')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }
}
