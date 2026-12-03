<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Two-step sign-in: the code page shown after a correct password, and the
 * account page where staff and partners switch it on or off.
 */
class TwoFactorController extends Controller
{
    private const SETUP_KEY = 'two_factor.setup_secret';

    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    // ── Sign-in code page ────────────────────────────────────────────────────

    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $this->twoFactor->pending($request)) {
            return redirect()->route('signin')->with('error', 'Your sign-in expired. Please enter your password again.');
        }

        return view('auth.two-factor-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:20']);

        $pending = $this->twoFactor->pending($request);
        if (! $pending) {
            return redirect()->route('signin')->with('error', 'Your sign-in expired. Please enter your password again.');
        }

        $user = $pending['user'];
        if (! $this->twoFactor->verify($user, (string) $request->input('code'))) {
            $this->log($user->id, 'two_factor_failed', 'Wrong two-step sign-in code');

            return back()->withErrors(['code' => 'That code is not valid. Enter the current 6-digit code from your app, or a recovery code.']);
        }

        $this->twoFactor->clearPending($request);
        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();
        $user->recordLogin($request->ip());

        return redirect($pending['redirect'])->with('success', $pending['welcome']);
    }

    // ── Account settings ─────────────────────────────────────────────────────

    public function settings(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->twoFactor->availableFor($user), 403);

        $enabled = $this->twoFactor->enabledFor($user);
        $secret = null;
        $uri = null;
        if (! $enabled) {
            $secret = $request->session()->get(self::SETUP_KEY) ?: $this->twoFactor->generateSecret();
            $request->session()->put(self::SETUP_KEY, $secret);
            $issuer = (string) (\App\Models\SiteSetting::get('site_name') ?: config('app.name', 'Prime Booking'));
            $uri = $this->twoFactor->provisioningUri($secret, (string) $user->email, $issuer);
        }

        return view('auth.two-factor-settings', [
            'user'          => $user,
            'enabled'       => $enabled,
            'secret'        => $secret,
            'uri'           => $uri,
            'recoveryLeft'  => $enabled ? $this->twoFactor->recoveryCodesLeft($user) : 0,
            'recoveryCodes' => $request->session()->pull('two_factor.recovery_codes'),
            'backUrl'       => $user->isAdmin() ? route('admin.dashboard') : route('vendor.dashboard'),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->twoFactor->availableFor($user), 403);
        $request->validate(['code' => 'required|string|max:20']);

        $secret = (string) $request->session()->get(self::SETUP_KEY, '');
        $codes = $secret !== '' ? $this->twoFactor->enable($user, $secret, (string) $request->input('code')) : null;
        if ($codes === null) {
            return back()->withErrors(['code' => 'That code did not match. Check the time on your phone and try the newest code.']);
        }

        $request->session()->forget(self::SETUP_KEY);
        $request->session()->put('two_factor.recovery_codes', $codes);
        $this->log($user->id, 'two_factor_enabled', 'Two-step sign-in turned on');

        return redirect()->route('two-factor.settings')->with('success', 'Two-step sign-in is on. Save your recovery codes now.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->twoFactor->availableFor($user), 403);
        $request->validate(['password' => 'required|string', 'code' => 'required|string|max:20']);

        if (! Hash::check((string) $request->input('password'), (string) $user->password)
            || ! $this->twoFactor->verify($user, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Password or code is not correct.']);
        }

        $this->twoFactor->disable($user);
        $this->log($user->id, 'two_factor_disabled', 'Two-step sign-in turned off');

        return redirect()->route('two-factor.settings')->with('success', 'Two-step sign-in is off.');
    }

    private function log(int $userId, string $action, string $description): void
    {
        try {
            ActivityLog::create([
                'user_id'     => $userId,
                'action'      => $action,
                'description' => $description,
                'ip_address'  => request()->ip(),
                'user_agent'  => substr((string) request()->userAgent(), 0, 255),
            ]);
        } catch (\Throwable) {
            // Logging must never block signing in.
        }
    }
}
