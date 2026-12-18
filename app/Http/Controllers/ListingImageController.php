<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Manage the images of one listing. Adding or removing images counts as
 * updating the listing, so the ListingPolicy "update" rule applies.
 */
class ListingImageController extends Controller
{
    public function create(Listing $listing)
    {
        Gate::authorize('update', $listing);

        return inertia('Listing/Images', [
            'listing' => $listing->load('images'),
        ]);
    }

    public function store(Request $request, Listing $listing)
    {
        Gate::authorize('update', $listing);

        $request->validate(
            [
                'images' => ['required', 'array', 'max:10'],
                // "image" checks the file's real content, "mimes" limits the
                // formats (no SVG, which can contain scripts), max is in KB.
                'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            [
                'images.required' => 'Choose at least one image.',
                'images.max' => 'You can upload up to 10 images at a time.',
                'images.*.image' => 'File #:position is not an image.',
                'images.*.mimes' => 'File #:position must be a JPG, PNG or WebP image.',
                'images.*.max' => 'File #:position is larger than 5 MB.',
                'images.*.uploaded' => 'File #:position failed to upload.',
            ],
        );

        $files = $request->file('images');

        foreach ($files as $file) {
            // store() gives each file a random unique name, so uploads can't
            // overwrite each other or reuse a user-chosen filename.
            $path = $file->store("listings/{$listing->id}", 'public');
            $listing->images()->create(['path' => $path]);
        }

        return back()->with('success', count($files) === 1 ? 'Image was uploaded!' : count($files).' images were uploaded!');
    }

    public function destroy(Listing $listing, ListingImage $image)
    {
        Gate::authorize('update', $listing);

        // The ListingImage model deletes the file from disk as well.
        $image->delete();

        return back()->with('success', 'Image was deleted!');
    }
}
