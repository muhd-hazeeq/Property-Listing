<?php

use App\Jobs\GenerateImageVariants;
use App\Models\ListingImage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Saved search alerts, every morning. On a server, cron runs
// "php artisan schedule:run" each minute to start it at the right time.
Schedule::command('searches:notify')
    ->dailyAt('08:00')
    ->timezone('Asia/Kuala_Lumpur')
    ->withoutOverlapping();

// Queue resized copies for photos that don't have them all yet, e.g. ones
// uploaded before thumbnails existed: php artisan images:variants
Artisan::command('images:variants', function () {
    $count = 0;

    ListingImage::whereNull('card_path')->orWhereNull('preview_path')->each(function (ListingImage $image) use (&$count) {
        GenerateImageVariants::dispatch($image);
        $count++;
    });

    $this->info("Queued {$count} photo(s). The queue worker will resize them.");
})->purpose('Make the smaller copies for photos that miss any');
