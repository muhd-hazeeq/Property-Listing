<?php

namespace App\Http\Controllers;

use App\Enums\ListingType;
use Illuminate\Http\Request;

/**
 * "My listings": the logged-in user's own listings plus a few totals.
 * With ?deleted=1 it shows the user's soft-deleted listings instead.
 *
 * Everything is queried through $request->user()->listings(), so another
 * user's listings can never appear here, whatever is in the URL.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $listings = $request->user()->listings();
        $showDeleted = $request->boolean('deleted');

        // Soft-deleted rows are excluded from queries automatically;
        // onlyTrashed() asks for just those instead.
        $query = $showDeleted
            ? (clone $listings)->onlyTrashed()->latest('deleted_at')
            : (clone $listings)->latest();

        return inertia('Dashboard', [
            'showDeleted' => $showDeleted,
            'stats' => [
                'listings' => (clone $listings)->count(),
                'drafts' => (clone $listings)->whereNull('published_at')->count(),
                'without_images' => (clone $listings)->doesntHave('images')->count(),
                // Sale prices and monthly rents are kept apart: adding them
                // together would give a meaningless number.
                'sale_value' => (int) (clone $listings)->where('listing_type', ListingType::Sale)->sum('price'),
                'monthly_rent' => (int) (clone $listings)->where('listing_type', ListingType::Rent)->sum('price'),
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
