<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Optional two-step sign-in for staff and partner accounts (admin, super admin, vendor).
 *
 * Time-based one-time codes (RFC 6238: HMAC-SHA1, 30-second steps, 6 digits), the
 * same codes Google Authenticator, Microsoft Authenticator, Authy and 1Password show.
 * A code is accepted once only (the last used time step is stored), with one step of
 * clock drift either way. Eight single-use recovery codes are issued at set-up.
 *
 * Sign-in flow: the password check passes → {@see startChallenge()} keeps only the user
 * id in the session (no login yet) → the code page calls {@see completeChallenge()}.
 */
class TwoFactorService
{
    public const DIGITS = 6;
    public const PERIOD = 30;
    public const RECOVERY_CODES = 8;
    private const PENDING_KEY = 'two_factor.pending';
    private const PENDING_MINUTES = 10;
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function enabledFor(User $user): bool
    {
        return $user->two_factor_confirmed_at !== null && (string) $user->two_factor_secret !== '';
    }

    /** Roles that may turn on two-step sign-in. */
    public function availableFor(User $user): bool
    {
        return in_array($user->role, ['admin', 'super_admin', 'vendor'], true);
    }

    // ── Secrets and codes ────────────────────────────────────────────────────

    /** A new random 160-bit secret, base32 (what authenticator apps expect). */
    public function generateSecret(): string
    {
        $bytes = random_bytes(20);
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::BASE32[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    /** otpauth:// link for the QR code / manual entry. */
    public function provisioningUri(string $secret, string $accountLabel, string $issuer): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $accountLabel)
            . '?secret=' . $secret
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    /** The code for a given time step (exposed for tests). */
    public function codeAt(string $secret, int $timeStep): string
    {
        $key = $this->base32Decode($secret);
        $counter = pack('N*', 0, $timeStep);           // 64-bit big-endian
        $hash = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public function currentStep(?int $timestamp = null): int
    {
        return intdiv($timestamp ?? time(), self::PERIOD);
    }

    /**
     * The time step a code belongs to (current ±1), or null when it matches none.
     * Constant-time comparison.
     */
    public function matchStep(string $secret, string $code, ?int $timestamp = null): ?int
    {
        $code = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($code) !== self::DIGITS || $secret === '') {
            return null;
        }
        $now = $this->currentStep($timestamp);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if (hash_equals($this->codeAt($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Check a code (or a recovery code) for a user with two-step sign-in on.
     * A time code is accepted once: replaying it, or any older one, fails.
     * A recovery code is spent when used. Row-locked against parallel replays.
     */
    public function verify(User $user, string $input): bool
    {
        $input = trim($input);
        if ($input === '' || ! $this->enabledFor($user)) {
            return false;
        }

        return DB::transaction(function () use ($user, $input) {
            /** @var User $locked */
            $locked = User::whereKey($user->id)->lockForUpdate()->first();

            $step = $this->matchStep((string) $locked->two_factor_secret, $input);
            if ($step !== null) {
                if ($locked->two_factor_last_step !== null && $step <= (int) $locked->two_factor_last_step) {
                    return false;
                }
                $locked->forceFill(['two_factor_last_step' => $step])->save();
                $user->setRawAttributes($locked->getAttributes(), true);

                return true;
            }

            // Recovery code (format XXXXX-XXXXX), single use.
            $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');
            $codes = (array) ($locked->two_factor_recovery_codes ?? []);
            foreach ($codes as $i => $hash) {
                if (strlen($normalized) === 10 && Hash::check($normalized, (string) $hash)) {
                    unset($codes[$i]);
                    $locked->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                    $user->setRawAttributes($locked->getAttributes(), true);

                    return true;
                }
            }

            return false;
        });
    }

    /**
     * Turn two-step sign-in on after the user proved the app works ($code from it).
     *
     * @return list<string>|null the plain recovery codes (shown once), or null when the code is wrong
     */
    public function enable(User $user, string $secret, string $code): ?array
    {
        $step = $this->matchStep($secret, $code);
        if ($step === null) {
            return null;
        }

        $plain = [];
        $hashed = [];
        for ($i = 0; $i < self::RECOVERY_CODES; $i++) {
            $raw = strtoupper(Str::random(10));
            $plain[] = substr($raw, 0, 5) . '-' . substr($raw, 5);
            $hashed[] = Hash::make($raw);
        }

        $user->forceFill([
            'two_factor_secret'         => $secret,
            'two_factor_recovery_codes' => $hashed,
            'two_factor_confirmed_at'   => now(),
            'two_factor_last_step'      => $step,
        ])->save();

        return $plain;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
            'two_factor_last_step'      => null,
        ])->save();
    }

    public function recoveryCodesLeft(User $user): int
    {
        return count((array) ($user->two_factor_recovery_codes ?? []));
    }

    // ── Sign-in challenge ────────────────────────────────────────────────────

    /**
     * Password was right and the account has two-step sign-in: remember who is signing in
     * (not logged in yet) and send them to the code page.
     */
    public function startChallenge(Request $request, User $user, bool $remember, string $redirectTo, string $welcome): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->put(self::PENDING_KEY, [
            'user_id'  => $user->id,
            'remember' => $remember,
            'redirect' => $redirectTo,
            'welcome'  => $welcome,
            'expires'  => now()->addMinutes(self::PENDING_MINUTES)->timestamp,
        ]);

        return redirect()->route('two-factor.challenge');
    }

    /** @return array{user: User, remember: bool, redirect: string, welcome: string}|null */
    public function pending(Request $request): ?array
    {
        $p = $request->session()->get(self::PENDING_KEY);
        if (! is_array($p) || ($p['expires'] ?? 0) < time()) {
            $request->session()->forget(self::PENDING_KEY);

            return null;
        }
        $user = User::find($p['user_id'] ?? 0);
        if (! $user || $user->isBlocked() || ! $this->enabledFor($user)) {
            $request->session()->forget(self::PENDING_KEY);

            return null;
        }

        return ['user' => $user, 'remember' => (bool) $p['remember'], 'redirect' => (string) $p['redirect'], 'welcome' => (string) $p['welcome']];
    }

    public function clearPending(Request $request): void
    {
        $request->session()->forget(self::PENDING_KEY);
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $secret) ?? '');
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::BASE32, $char)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
