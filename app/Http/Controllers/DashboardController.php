<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * "My listings": the logged-in user's own listings plus a few totals.
 *
 * Everything is queried through $request->user()->listings(), so another
 * user's listings can never appear here, whatever is in the URL.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $listings = $request->user()->listings();

        return inertia('Dashboard', [
            'stats' => [
                'listings' => (clone $listings)->count(),
                'without_images' => (clone $listings)->doesntHave('images')->count(),
                'total_value' => (int) (clone $listings)->sum('price'),
            ],
            'listings' => $listings
                ->with('images')
                ->latest()
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString(),
        ]);
    }
}
