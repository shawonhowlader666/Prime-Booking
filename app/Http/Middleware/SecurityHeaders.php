<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SecurityHeaders — Enforces Enterprise HTTP Security Headers on all web responses.
 */
class SecurityHeaders
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Apply headers to all HTTP responses
        if ($response instanceof \Symfony\Component\HttpFoundation\Response) {
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('X-XSS-Protection', '1; mode=block');
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
            // Only the Trip Board form records sound (the organizer's voice message).
            $microphone = $request->routeIs('trip-board.create', 'trip-board.edit', 'admin.trips.edit') ? '(self)' : '()';
            // Only the check-in page reads tickets with the camera.
            $camera = $request->routeIs('trip-board.checkin') ? '(self)' : '()';
            $response->headers->set('Permissions-Policy', "camera={$camera}, microphone={$microphone}, geolocation=(self)");
            if ($request->isSecure() || app()->environment('production')) {
                $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            }
        }

        return $response;
    }
}
