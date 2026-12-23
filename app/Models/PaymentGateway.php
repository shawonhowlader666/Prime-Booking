<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * PaymentGateway — Manages bKash, Nagad, SSLCommerz, and Pay-at-Hotel configurations.
 * API keys are encrypted at rest via Laravel's built-in 'encrypted' cast.
 */
class PaymentGateway extends Model
{
    use HasFactory;

    protected $fillable = [
        'gateway_code',
        'name',
        'is_active',
        'is_sandbox',
        'api_key',
        'api_secret',
        'merchant_id',
        'settings',
    ];

    /**
     * Sensitive keys are automatically encrypted/decrypted by Laravel.
     * Plain text is never written to the database.
     */
    protected $casts = [
        'is_active'  => 'boolean',
        'is_sandbox' => 'boolean',
        'settings'   => 'array',
        'api_key'    => 'encrypted',
        'api_secret' => 'encrypted',
    ];

    /** @return Builder Active gateways only */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Seeders and older defaults stored sample strings in the credential columns.
     * Those are not real keys; treat them as empty.
     */
    /**
     * A value from the `settings` column. Secrets kept there (the bKash merchant password) are
     * stored encrypted with an "enc:" prefix; older plain values are still read.
     */
    public function secretSetting(string $key): string
    {
        $value = is_array($this->settings) ? (string) ($this->settings[$key] ?? '') : '';

        if (! str_starts_with($value, 'enc:')) {
            return $value;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString(substr($value, 4));
        } catch (\Throwable) {
            return '';
        }
    }

    public static function realCredential(mixed $value): string
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match('/sandbox_|_sandbox|sample|_test$|test_|_prime$|store_passwd|store_id|store_pass|MERCHANT_0|^0177\d{7}$|^CASH_DESK$/i', $value)) {
            return '';
        }

        return $value;
    }

    /**
     * A stored credential, or '' when there is none or it can no longer be read.
     *
     * The columns are encrypted with APP_KEY. After a key change (or a database copied
     * from another installation) the stored text cannot be decrypted; reading the
     * attribute directly would then throw on the admin page and at checkout. Callers
     * get '' instead, so the gateway counts as not configured until the key is entered again.
     */
    public function credential(string $field): string
    {
        try {
            return trim((string) $this->getAttribute($field));
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            \Illuminate\Support\Facades\Log::warning('Payment gateway credential cannot be decrypted; it must be entered again.', [
                'gateway' => $this->gateway_code,
                'field'   => $field,
            ]);

            return '';
        }
    }

    /** Something is stored in the column, readable or not. */
    public function hasStoredCredential(string $field): bool
    {
        return filled($this->getRawOriginal($field));
    }

    /** Stored, but written with a different APP_KEY: the administrator has to type it again. */
    public function credentialUnreadable(string $field): bool
    {
        return $this->hasStoredCredential($field) && $this->credential($field) === '';
    }

    /** Helper: is this gateway in live (production) mode? */
    public function isLive(): bool
    {
        return !$this->is_sandbox;
    }
}
