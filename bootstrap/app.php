<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogOutSuspendedUsers;
use App\Http\Middleware\RemoveInvalidText;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Outside the "web" group, so error pages get these headers too.
        $middleware->append(AddSecurityHeaders::class);

        // HandleInertiaRequests runs on every web request so Inertia can turn
        // controller responses into page objects and share props (like the
        // logged-in user and flash messages) with Vue.
        $middleware->web(append: [
            RemoveInvalidText::class,
            HandleInertiaRequests::class,
            LogOutSuspendedUsers::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Show error pages in the app's own style (resources/js/Pages/Error.vue)
        // instead of Laravel's plain ones. While debugging, 500/503 keep
        // Laravel's detailed error page so you can still see the stack trace.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($request->expectsJson()) {
                return $response;
            }

            // An expired or incomplete "confirm your email" link: offer a new one.
            if ($exception instanceof InvalidSignatureException && $request->routeIs('verification.verify')) {
                return redirect()->route('verification.notice')
                    ->with('error', 'That link has expired or is incomplete. Send a new one below.');
            }

            $status = $response->getStatusCode();
            // 405 = a URL that exists only for another method (e.g. GET on a
            // URL that only accepts a form POST). While debugging it shows
            // Laravel's details, since it usually means a routing mistake.
            $friendly = config('app.debug') ? [403, 404, 429] : [403, 404, 405, 429, 500, 503];

            // 429 = too many requests. For a form or button, stay on the page
            // and say so.
            if ($status === 429 && ! $request->isMethod('GET')) {
                return back()->with('error', 'Too many attempts. Please wait a minute and try again.');
            }

            if (in_array($status, $friendly)) {
                // To a visitor, a 405 is just a page that doesn't exist.
                return Inertia::render('Error', ['status' => $status === 405 ? 404 : $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            // 419 = the CSRF token expired (e.g. a form left open for hours).
            if ($status === 419) {
                return back()->with('error', 'The page expired. Please try again.');
            }

            return $response;
        });
    })->create();
