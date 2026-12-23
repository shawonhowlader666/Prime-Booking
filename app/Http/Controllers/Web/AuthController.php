<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SupportLogin;
use App\Models\User;
use App\Services\AuditService;
use App\Support\HotelDomain;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('pages.signin');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true, ...HotelDomain::onlyItsPeople()], $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'The email or password is wrong, or the account is off.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('success', __('Welcome, :name.', ['name' => Auth::user()->name]));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You are signed out.');
    }

    public function showForgotPassword(): View
    {
        return view('pages.password-reset');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink(['email' => $request->input('email'), 'is_active' => true, ...HotelDomain::onlyItsPeople()]);

        // The same answer whether or not the address exists, so accounts cannot be guessed.
        return back()->with('success', 'If this email has an account, a reset link is on its way.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('pages.password-new', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            [...$request->only('email', 'password', 'password_confirmation', 'token'), ...HotelDomain::onlyItsPeople()],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                event(new PasswordReset($user));
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Your password is saved. You can sign in now.')
            : back()->withErrors(['email' => 'This link has expired or was already used. Ask for a new one.'])->onlyInput('email');
    }

    /** The Prime Booking support link asks for one click, so link previews cannot use it up. */
    public function showSupportLogin(string $token): View
    {
        return view('pages.support-enter', ['token' => $token]);
    }

    public function supportLogin(Request $request, string $token): RedirectResponse
    {
        $login = DB::transaction(function () use ($token) {
            $login = SupportLogin::where('token_hash', hash('sha256', $token))->where(HotelDomain::onlyItsPeople())->whereNull('used_at')
                ->where('expires_at', '>', now())->lockForUpdate()->first();
            $login?->update(['used_at' => now()]);

            return $login;
        });
        $owner = $login ? User::withoutGlobalScopes()->where('hotel_id', $login->hotel_id)->where('role', 'HOTEL_OWNER')
            ->where('is_active', true)->oldest('id')->first() : null;

        if (! $owner) {
            return redirect()->route('login')->withErrors(['email' => 'This link has expired. Ask for a new one.']);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        Auth::guard('web')->login($owner);
        $request->session()->regenerate();
        $request->session()->put('support_actor', $login->actor);
        AuditService::log($login->hotel_id, 'SUPPORT_LOGIN', $login, newValues: ['actor' => $login->actor, 'reason' => $login->reason]);

        return redirect()->route('dashboard')->with('success', __('Opened :hotel as :person.', ['hotel' => $login->hotel->name, 'person' => $login->actor]));
    }
}
