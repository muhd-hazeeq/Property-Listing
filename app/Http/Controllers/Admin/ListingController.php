<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\Request;

/**
 * The admin's list of listings. Drafts aren't included: they are private to
 * their owner and there is nothing public to moderate.
 */
class ListingController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status') === 'removed' ? 'removed' : 'live';
        $ownerId = filter_var($request->query('owner'), FILTER_VALIDATE_INT) ?: null;
        $keywords = is_string($request->query('q')) ? $request->query('q') : null;

        $listings = Listing::query()
            ->when($ownerId, fn ($query) => $query->where('user_id', $ownerId))
            ->search($keywords);

        $live = (clone $listings)->published();
        $removed = (clone $listings)->whereNotNull('removed_at');

        return inertia('Admin/Listings', [
            'filters' => (object) array_filter(['q' => $keywords, 'owner' => $ownerId]),
            'status' => $status,
            'counts' => [
                'live' => (clone $live)->count(),
                'removed' => (clone $removed)->count(),
            ],
            'listings' => ($status === 'removed' ? $removed->latest('removed_at') : $live->latest('published_at'))
                ->orderByDesc('id')
                ->with(['images', 'owner:id,name,email,suspended_at'])
                ->paginate(15)
                ->withQueryString(),
        ]);
    }
}
