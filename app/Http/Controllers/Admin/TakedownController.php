<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Notifications\ListingTakenDown;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Taking a listing off the site (POST) and putting it back (DELETE).
 */
class TakedownController extends Controller
{
    public function store(Request $request, Listing $listing)
    {
        Gate::authorize('moderate', $listing);

        $validated = $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            ['reason.required' => 'Tell the owner why the listing is being taken down.'],
        );

        // Only the first click counts, so the owner gets one email.
        if ($listing->removed_at === null) {
            $listing->forceFill(['removed_at' => now(), 'removal_reason' => $validated['reason']])->save();
            $listing->owner?->notify(new ListingTakenDown($listing->title, $validated['reason']));
        }

        return back()->with('success', 'Listing was taken down. The owner will get an email with the reason.');
    }

    public function destroy(Listing $listing)
    {
        Gate::authorize('moderate', $listing);

        $listing->forceFill(['removed_at' => null, 'removal_reason' => null])->save();

        return back()->with('success', 'The takedown was lifted.');
    }
}
