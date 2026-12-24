<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Pages of a menu that an admin switched off for this vendor do not open, also not by their address. */
class VendorMenuAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $menu = self::menuOf((string) $request->route()?->getName());
        if ($menu === null || ! in_array($menu, $request->user()->vendorMenusOff(), true)) {
            return $next($request);
        }

        $message = 'This menu is not open for your account. Contact Prime Booking if you need it.';

        return $request->expectsJson()
            ? response()->json(['success' => false, 'message' => $message], 403)
            : redirect()->route('vendor.dashboard')->with('error', $message);
    }

    public static function menuOf(string $route): ?string
    {
        foreach (config('vendor-menus') as $key => $menu) {
            if (Str::is($menu['routes'], $route)) {
                return $key;
            }
        }

        return null;
    }
}
