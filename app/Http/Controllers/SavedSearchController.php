<?php

namespace App\Http\Controllers;

use App\Enums\ListingType;
use App\Models\SavedSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SavedSearchController extends Controller
{
    public function index(Request $request)
    {
        return inertia('SavedSearch/Index', [
            'searches' => $request->user()->savedSearches()->latest()->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'listing_type' => ['required', Rule::enum(ListingType::class)],
            'filters' => ['present', 'array'],
        ]);

        $filters = SavedSearch::cleanFilters($validated['filters']);
        $searches = $request->user()->savedSearches()->get();

        if ($filters === []) {
            return back()->with('error', 'Choose at least one filter before saving a search.');
        }

        if ($searches->count() >= SavedSearch::MAX_PER_USER) {
            return back()->with('error', 'You can save up to '.SavedSearch::MAX_PER_USER.' searches. Delete one first.');
        }

        // == compares the filters whatever order they are in.
        if ($searches->contains(fn (SavedSearch $search) => $search->listing_type->value === $validated['listing_type'] && $search->filters == $filters)) {
            return back()->with('success', 'You have already saved this search.');
        }

        $request->user()->savedSearches()->create([
            'listing_type' => $validated['listing_type'],
            'filters' => $filters,
            'last_checked_at' => now(),
        ]);

        return back()->with('success', 'Search saved! We will email you when new listings match.');
    }

    // Turn email alerts on or off.
    public function update(Request $request, SavedSearch $savedSearch)
    {
        Gate::authorize('update', $savedSearch);

        $notify = $request->validate(['notify' => ['required', 'boolean']])['notify'];

        // Turning alerts back on starts from now, rather than emailing
        // everything that was published while they were off.
        $savedSearch->update($notify && ! $savedSearch->notify
            ? ['notify' => true, 'last_checked_at' => now()]
            : ['notify' => $notify]);

        return back()->with('success', $notify ? 'Email alerts are on.' : 'Email alerts are paused.');
    }

    public function destroy(SavedSearch $savedSearch)
    {
        Gate::authorize('delete', $savedSearch);

        $savedSearch->delete();

        return back()->with('success', 'Saved search was deleted.');
    }
}
