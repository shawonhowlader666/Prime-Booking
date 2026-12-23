<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Auth\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps an administrator out of the panel pages and actions they were not given.
 * Runs after the role check, on every /admin route; with a section name, on routes elsewhere.
 */
class AdminSectionAccess
{
    public function handle(Request $request, Closure $next, ?string $section = null): Response
    {
        $user = $request->user();

        // "admin.section:finance" — a route outside /admin that needs one named section.
        // Non-admin accounts pass through: their own role rules apply.
        if ($section !== null) {
            if (! $user || ! in_array($user->role, ['admin', 'super_admin'], true)) {
                return $next($request);
            }

            // A temporary password opens nothing here either; the own one is set in the panel.
            $impersonated = $request->hasSession() && $request->session()->has('impersonator_id');
            if ($user->must_change_password && ! $impersonated) {
                return response()->json(['success' => false, 'message' => 'Set your own password first.'], 403);
            }

            // Staff work in the admin panel; the vendor panel is for hotel owners.
            $allowed = $section === 'vendor-panel' ? AdminAccess::staffOf($user) === null : AdminAccess::holds($user, $section);

            return $allowed ? $next($request) : $this->refuse($request);
        }

        // A password set by someone else is replaced before anything else is opened.
        if ($user?->must_change_password && ! $request->session()->has('impersonator_id') && ! $request->routeIs('admin.my.password', 'admin.my.password.update')) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Set your own password first.'], 403)
                : redirect()->route('admin.my.password');
        }

        return AdminAccess::allows($request) ? $next($request) : $this->refuse($request);
    }

    private function refuse(Request $request): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => 'Your account does not have access to this section.'], 403);
        }

        $staff = AdminAccess::staffOf($request->user());
        if ($staff === null) {
            return redirect()->route('admin.dashboard')->with('error', 'Your account does not have access to that section. Ask a super admin to enable it.');
        }

        // The dashboard is where every sign-in lands: staff without it go to their own page, without a complaint.
        $to = redirect()->route('admin.my.index');

        return $request->routeIs('admin.dashboard') ? $to : $to->with('error', 'Your role does not allow that. Ask your administrator if you need it.');
    }
}
