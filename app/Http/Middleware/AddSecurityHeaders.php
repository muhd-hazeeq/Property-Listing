<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headers that tell browsers to be stricter with our pages.
 */
class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            // No other site may show ours in a frame, where it could trick
            // people into clicking something ("clickjacking"). The first is
            // the modern way, the second is for old browsers. The rest of the
            // policy blocks plugins, and forms or links redirected elsewhere.
            'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'",
            'X-Frame-Options' => 'SAMEORIGIN',
            // Don't guess file types: a text file must never run as a script.
            'X-Content-Type-Options' => 'nosniff',
            // Other sites only learn our domain, not which page you were on.
            // (OpenStreetMap needs at least the domain to serve map tiles.)
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ]);

        // Only use HTTPS from now on. Sent only over HTTPS, so never locally.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // PHP announces its exact version by default.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
