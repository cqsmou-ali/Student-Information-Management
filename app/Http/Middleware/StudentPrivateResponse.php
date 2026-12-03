<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Prevent browser and intermediary caches from retaining student-specific pages. */
class StudentPrivateResponse
{
    public function handle(Request $request, Closure $next)
    {
        $isStudent = $request->user()?->role === 'student';
        $response = $next($request);

        if ($isStudent) {
            $response->headers->set('Cache-Control', 'private, no-cache, no-store, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
