<?php

namespace App\Http\Middleware;

use App\Support\HotelDomain;
use App\Support\Menus;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs a signed-in request inside the person's hotel. Every tenant query is limited to it.
 * Must come after the auth middleware: before that the session has not been read yet.
 */
class UseTenant
{
    /** Pages a hotel can still open when its subscription has ended. */
    private const ALWAYS_OPEN = ['subscription', 'logout', 'api/v1/auth/*'];

    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $hotel = $user->hotel;

        if (! $user->is_active || ! $hotel) {
            return $this->signOut($request, 'This account is not active. Please contact your hotel manager.');
        }
        if (($here = HotelDomain::current()) && ! $here->is($hotel)) {
            return $this->signOut($request, 'The email or password is wrong, or the account is off.');
        }
        if ($hotel->archived_at) {
            return $this->signOut($request, 'This hotel is closed. Please contact support.');
        }

        if (! $hotel->isSubscriptionActive() && ! $request->is(...self::ALWAYS_OPEN)) {
            $message = 'The plan has ended or is paused. Please contact support.';

            return $request->expectsJson() || $request->is('api/*')
                ? response()->json([
                    'success' => false,
                    'message' => $message,
                    'subscription_status' => $hotel->subscription_status,
                ], 403)
                : redirect()->route('subscription.show')->with('warning', $message);
        }

        if (! Menus::allows($hotel, $request)) {
            abort(403, Menus::REFUSED);
        }

        $this->seen($request);

        return $this->tenant->runFor($hotel, fn () => $next($request));
    }

    /** At most one write in 15 minutes a person. A visit by support is not use by the hotel. */
    private function seen(Request $request): void
    {
        $user = $request->user();
        $support = $request->hasSession() && $request->session()->has('support_actor');
        if (! $support && ($user->last_seen_at === null || $user->last_seen_at->lt(now()->subMinutes(15)))) {
            DB::table('users')->where('id', $user->id)->update(['last_seen_at' => now()]);
        }
    }

    private function signOut(Request $request, string $message): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
