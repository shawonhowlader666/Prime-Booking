<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a banned account out on its very next request, on every route.
 *
 * Role-protected routes already did this, but customer pages (profile, bookings,
 * checkout) only require "auth", so a session opened before the ban kept working.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isBlocked()) {
            return $next($request);
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => 'Your account has been suspended.'], 403);
        }

        return redirect()->route('signin')->with('error', 'Your account has been suspended. Contact support.');
    }
}
