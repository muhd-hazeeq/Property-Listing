<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // At most 10 enquiries an hour per user, against spam. Instead of a
        // bare "429 Too Many Requests" page, the form shows a message.
        RateLimiter::for('enquiries', fn (Request $request) => Limit::perHour(10)
            ->by($request->user()->id)
            ->response(fn () => back()->withErrors([
                'message' => 'You have sent a lot of enquiries recently. Please try again in an hour.',
            ])));
    }
}
