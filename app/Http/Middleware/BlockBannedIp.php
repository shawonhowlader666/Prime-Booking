<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\BannedIp;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses every request from a network address an administrator has blocked.
 * The list is small and read on each request, so it is cached for a minute and
 * dropped from the cache whenever an address is blocked or released.
 */
class BlockBannedIp
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $banned = Cache::remember('pb_banned_ips', 60, fn () => BannedIp::pluck('ip_address')->all());
        } catch (\Throwable $e) {
            // A database or cache fault must not take the whole site down.
            $banned = [];
        }

        if ($banned !== [] && in_array($request->ip(), $banned, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Access from your network has been blocked.'], 403);
            }

            abort(403, 'Access from your network has been blocked. Please contact support.');
        }

        return $next($request);
    }
}
