<?php

namespace App\Http\Middleware;

use App\Enums\ListingType;
use App\Enums\MalaysianState;
use App\Enums\PropertyType;
use App\Models\Enquiry;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * Shared props are available on every page as usePage().props.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                // A closure, so the query only runs when a page is rendered.
                'unreadEnquiries' => fn () => $request->user()
                    ? Enquiry::receivedBy($request->user())->unread()->count()
                    : 0,
            ],
            // Set with redirect()->with('success', '...') or ->with('error', '...').
            // Flashed session data lasts for exactly one following request.
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            // The choices for listing fields, with their display labels, for
            // forms, filters and badges. The PHP enums are the single source:
            // add a property type there and every page picks it up.
            'listingOptions' => fn () => [
                'types' => ListingType::options(),
                'propertyTypes' => PropertyType::options(),
                'states' => MalaysianState::options(),
            ],
        ];
    }
}
