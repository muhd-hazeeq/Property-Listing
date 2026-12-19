<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateImageVariants;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Support\PhotoCleaner;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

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
                // "bail" stops at a file's first problem.
                'images.*' => [
                    'bail', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120',
                    function (string $attribute, mixed $file, Closure $fail) {
                        if (PhotoCleaner::isTooLarge($file->getRealPath())) {
                            $fail('File #:position has too many pixels (over 25 megapixels). Make it smaller and try again.');
                        }
                    },
                ],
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

        // Remove hidden data such as the GPS position before anything is
        // stored. All files are done first, so one bad file stores nothing.
        foreach ($files as $index => $file) {
            set_time_limit(60); // Restarts PHP's timer for each photo.

            try {
                PhotoCleaner::clean($file->getRealPath());
            } catch (Throwable $e) {
                report($e);

                throw ValidationException::withMessages([
                    "images.{$index}" => 'File #'.($index + 1).' could not be read. It may be damaged.',
                ]);
            }
        }

        // New photos go after the existing ones, so the cover stays the same.
        $next = ($listing->images()->max('position') ?? -1) + 1;

        foreach ($files as $index => $file) {
            // store() gives each file a random unique name, so uploads can't
            // overwrite each other or reuse a user-chosen filename.
            $path = $file->store("listings/{$listing->id}", config('filesystems.photos'));
            $image = $listing->images()->create(['path' => $path, 'position' => $next + $index]);

            // Resize in the background (the queue worker), not in this request.
            GenerateImageVariants::dispatch($image);
        }

        return back()->with('success', count($files) === 1 ? 'Image was uploaded!' : count($files).' images were uploaded!');
    }

    /**
     * Save a new photo order. The page sends every photo id of the listing,
     * first one = cover photo.
     */
    public function reorder(Request $request, Listing $listing)
    {
        Gate::authorize('update', $listing);

        $ids = $listing->images()->pluck('id');

        $validated = $request->validate([
            // Exactly this listing's photos, each once: no ids from another
            // listing, none left out, no duplicates.
            'order' => ['required', 'array', 'size:'.$ids->count()],
            'order.*' => ['integer', 'distinct', Rule::in($ids)],
        ]);

        // One transaction: either every position is saved or none is.
        DB::transaction(function () use ($listing, $validated) {
            foreach ($validated['order'] as $position => $id) {
                $listing->images()->whereKey($id)->update(['position' => $position]);
            }
        });

        return back()->with('success', 'Photo order was saved!');
    }

    public function destroy(Listing $listing, ListingImage $image)
    {
        Gate::authorize('update', $listing);

        // The ListingImage model deletes the file from disk as well.
        $image->delete();

        return back()->with('success', 'Image was deleted!');
    }
}
