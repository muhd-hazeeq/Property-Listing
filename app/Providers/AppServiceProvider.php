<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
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

        $this->configureForProxies();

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

    /**
     * Behind a host's proxy the app itself only sees plain HTTP requests from
     * the proxy. See "trusted_proxies" in config/app.php.
     */
    private function configureForProxies(): void
    {
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies);
            // Not X-Forwarded-Host: a visitor could use it to put another
            // site's address in links.
            TrustProxies::withHeaders(
                Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
            );
        }

        // On a live site, build every link from APP_URL instead of from the
        // request. This also stops password reset emails from linking to
        // whatever host name an attacker sends.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::useOrigin(config('app.url'));
            URL::forceHttps();
        }
    }
}
