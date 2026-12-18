<?php

use App\Jobs\GenerateImageVariants;
use App\Models\ListingImage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Queue resized copies for photos that don't have them yet, e.g. ones
// uploaded before thumbnails existed: php artisan images:variants
Artisan::command('images:variants', function () {
    $count = 0;

    ListingImage::whereNull('card_path')->each(function (ListingImage $image) use (&$count) {
        GenerateImageVariants::dispatch($image);
        $count++;
    });

    $this->info("Queued {$count} photo(s). The queue worker will resize them.");
})->purpose('Make thumbnails for photos that have none');
