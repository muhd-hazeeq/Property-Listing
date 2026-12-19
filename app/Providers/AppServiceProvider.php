<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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

        // Ids in URLs must be numbers (that fit a bigint): /listing/abc is "not
        // found" straight away, instead of a database error on PostgreSQL.
        foreach (['listing', 'image', 'enquiry', 'savedSearch', 'user'] as $id) {
            Route::pattern($id, '[0-9]{1,18}');
        }

        // The admin pages: used as the can:admin middleware in routes/web.php.
        Gate::define('admin', fn (User $user) => $user->is_admin);

        // The contact page is open to guests, so this limit is per IP address.
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)
            ->by($request->ip())
            ->response(fn () => back()->withErrors([
                'message' => 'You have sent several messages recently. Please try again in an hour.',
            ])));

        // Against bots creating accounts in bulk. Not too strict: people on
        // the same mobile network or office Wi-Fi can share one IP address.
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(20)
            ->by($request->ip())
            ->response(fn () => back()->withErrors([
                'email' => 'Too many sign-ups from your network. Please try again in an hour.',
            ])));

        // Two limits, whichever is reached first: per IP against bots, and per
        // email address so nobody's inbox can be flooded with reset links.
        RateLimiter::for('forgot-password', function (Request $request) {
            $email = $request->input('email');
            $tooMany = fn () => back()->withErrors([
                'email' => 'Too many password reset requests. Please try again in an hour.',
            ]);

            return [
                Limit::perHour(20)->by($request->ip())->response($tooMany),
                Limit::perHour(5)->by(is_string($email) ? Str::lower(trim($email)) : 'none')->response($tooMany),
            ];
        });

        // At most 10 enquiries an hour per user, against spam. Instead of a
        // bare "429 Too Many Requests" page, the form shows a message.
        RateLimiter::for('enquiries', fn (Request $request) => Limit::perHour(10)
            ->by($request->user()->id)
            ->response(fn () => back()->withErrors([
                'message' => 'You have sent a lot of enquiries recently. Please try again in an hour.',
            ])));
    }
}
