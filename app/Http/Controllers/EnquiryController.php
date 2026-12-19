<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Listing;
use App\Notifications\NewEnquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EnquiryController extends Controller
{
    /**
     * The owner's inbox: enquiries about any of their listings, newest first.
     */
    public function index(Request $request)
    {
        return inertia('Enquiry/Index', [
            'enquiries' => Enquiry::receivedBy($request->user())
                ->with(['listing:id,title,deleted_at', 'sender:id,name,email'])
                ->latest()
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }

    public function store(Request $request, Listing $listing)
    {
        Gate::authorize('enquire', $listing);
        // Also covers a suspended owner; see FavouriteController::store().
        abort_unless($listing->isVisible(), 403);

        $validated = $request->validate(
            [
                'message' => ['required', 'string', 'min:10', 'max:2000'],
                // Optional; digits with spaces, dashes or a leading +.
                'phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9 \-]{7,18}$/'],
            ],
            ['phone.regex' => 'Enter a phone number such as 012-345 6789.'],
        );

        $enquiry = $listing->enquiries()->make($validated);
        $enquiry->sender()->associate($request->user());
        $enquiry->save();

        // The owner may have changed their email and not confirmed the new one:
        // don't write to an address that might be someone else's. The enquiry
        // is in their inbox on the site either way.
        if ($listing->owner->hasVerifiedEmail()) {
            $listing->owner->notify(new NewEnquiry($enquiry));
        }

        return back()->with('success', 'Your enquiry was sent! The owner will reply to '.$request->user()->email.'.');
    }

    /**
     * Mark an enquiry read or unread (the inbox has a button for each).
     */
    public function update(Request $request, Enquiry $enquiry)
    {
        Gate::authorize('update', $enquiry);

        $validated = $request->validate(['read' => ['required', 'boolean']]);

        // Set directly: read_at isn't mass assignable, so it can't be
        // smuggled in through the enquiry form.
        $enquiry->read_at = $validated['read'] ? now() : null;
        $enquiry->save();

        return back();
    }
}
