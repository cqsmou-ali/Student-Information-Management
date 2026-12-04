<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'");

        // Web responses, including authenticated pages and logout redirects, must not be cached.
        $response->headers->set('Cache-Control', 'private, no-cache, no-store, max-age=0, must-revalidate');
        if (! $response->headers->has('Pragma')) {
            $response->headers->set('Pragma', 'no-cache');
        }
        if (! $response->headers->has('Expires')) {
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}
