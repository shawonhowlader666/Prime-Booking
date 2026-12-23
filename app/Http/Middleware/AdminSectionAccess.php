<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Auth\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps an administrator whose access was limited to some panel sections out of the others.
 * Runs after the role check, on every /admin route; with a section name, on routes elsewhere.
 */
class AdminSectionAccess
{
    public function handle(Request $request, Closure $next, ?string $section = null): Response
    {
        // "admin.section:finance" — a route outside /admin that needs one named section.
        // Non-admin accounts pass through: their own role rules apply.
        if ($section !== null) {
            $user = $request->user();
            if ($user && in_array($user->role, ['admin', 'super_admin'], true) && ! AdminAccess::holds($user, $section)) {
                return response()->json(['success' => false, 'message' => 'Your account does not have access to this section.'], 403);
            }

            return $next($request);
        }

        $segment = (string) $request->segment(2);

        if ($segment !== '' && ! AdminAccess::canOpenPath($request->user(), $segment)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Your account does not have access to this section.'], 403);
            }

            return redirect()->route('admin.dashboard')->with('error', 'Your account does not have access to that section. Ask a super admin to enable it.');
        }

        return $next($request);
    }
}
