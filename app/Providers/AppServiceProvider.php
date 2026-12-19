<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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

        // The admin pages: used as the can:admin middleware in routes/web.php.
        Gate::define('admin', fn (User $user) => $user->is_admin);

        // The contact page is open to guests, so this limit is per IP address.
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)
            ->by($request->ip())
            ->response(fn () => back()->withErrors([
                'message' => 'You have sent several messages recently. Please try again in an hour.',
            ])));

        // At most 10 enquiries an hour per user, against spam. Instead of a
        // bare "429 Too Many Requests" page, the form shows a message.
        RateLimiter::for('enquiries', fn (Request $request) => Limit::perHour(10)
            ->by($request->user()->id)
            ->response(fn () => back()->withErrors([
                'message' => 'You have sent a lot of enquiries recently. Please try again in an hour.',
            ])));
    }
}
