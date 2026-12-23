<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin > Settings > "Enable Maintenance Mode".
 *
 * Closes the public site and the vendor panel with a 503 page. Administrators keep working,
 * and so do the admin sign-in page, sign-out, and the payment gateways' return and
 * notification addresses (a guest who is paying when the switch is turned on must not lose money).
 */
class PublicMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if ((string) SiteSetting::get('maintenance_mode', '0') !== '1') {
            return $next($request);
        }

        $user = $request->user();
        if ($user && in_array($user->role, ['admin', 'super_admin'], true)) {
            return $next($request);
        }

        $slug = trim((string) config('app.admin_login_slug'), '/');
        if (($slug !== '' && $request->is($slug, $slug . '/*'))
            || $request->is('admin', 'admin/*', 'logout', 'payment/*', 'payments/*', 'up', 'two-factor*')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'The site is under maintenance. Please try again shortly.'], 503, ['Retry-After' => '600']);
        }

        return response()->view('errors.maintenance', [], 503, ['Retry-After' => '600']);
    }
}
