<?php

namespace App\Jobs;

use App\Models\ListingImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Makes three smaller copies of an uploaded photo:
 * - card:    640x480 WebP, cropped to fill, for listing cards and thumbnails;
 * - large:   WebP, at most 1600px on its longest side, for the listing page;
 * - preview: 1200x630 JPEG, cropped, for links shared in chat apps. That is
 *   the usual size for them, and JPEG is the format they all accept.
 *
 * It runs on the queue, so the upload request returns straight away
 * instead of waiting for every photo to be resized. Until it finishes the
 * site shows the original (see ListingImage::cardSrc()).
 */
class GenerateImageVariants implements ShouldQueue
{
    use Queueable;

    // Resizing a corrupt file will fail the same way every time.
    public int $tries = 2;

    // Laravel stores only the model's id in the queue and reloads it when
    // the job runs. If the photo was deleted in the meantime, the job is
    // skipped instead of failing.
    public bool $deleteWhenMissingModels = true;

    public function __construct(public ListingImage $image) {}

    public function handle(): void
    {
        $disk = Storage::disk('public');
        $original = $disk->get($this->image->path);

        if ($original === null) {
            return;
        }

        // GD is built into PHP, so no extra system software is needed.
        // The stored photo is already upright and has no hidden data: see
        // PhotoCleaner, which runs during the upload.
        $images = ImageManager::usingDriver(Driver::class);
        $base = 'listings/'.$this->image->listing_id.'/'.pathinfo($this->image->path, PATHINFO_FILENAME);

        $card = $images->decodeBinary($original)
            ->cover(640, 480)
            ->encodeUsingFormat(Format::WEBP, quality: 75);

        // scaleDown keeps the shape and never enlarges a small photo.
        $large = $images->decodeBinary($original)
            ->scaleDown(1600, 1600)
            ->encodeUsingFormat(Format::WEBP, quality: 82);

        $preview = $images->decodeBinary($original)
            ->cover(1200, 630)
            // JPEG has no transparency; without this a see-through PNG
            // could turn black.
            ->fillTransparentAreas('ffffff')
            ->encodeUsingFormat(Format::JPEG, quality: 80);

        $disk->put("{$base}-card.webp", $card->toString());
        $disk->put("{$base}-large.webp", $large->toString());
        $disk->put("{$base}-preview.jpg", $preview->toString());

        $this->image->update([
            'card_path' => "{$base}-card.webp",
            'large_path' => "{$base}-large.webp",
            'preview_path' => "{$base}-preview.jpg",
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        // Nothing for the owner to fix: the original keeps being shown.
        Log::warning('Could not make image variants', [
            'image' => $this->image->id ?? null,
            'error' => $exception?->getMessage(),
        ]);
    }
}
