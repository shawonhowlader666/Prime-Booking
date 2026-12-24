<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements \Illuminate\Contracts\Auth\MustVerifyEmail
{
    use HasFactory, Notifiable, HasApiTokens, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'status',
        'phone', 'avatar', 'country', 'city', 'dob', 'gender',
        'passport_number', 'passport_expiry',
        'trade_license', 'payout_method', 'account_no', 'account_holder',
        'google_id', 'currency_preference', 'prime_miles', 'pointsmax_programs', 'preferences', 'remember_token',
        'email_verified_at',
        'last_login_at', 'last_login_ip',
        'total_bookings', 'total_spent',
        'suspended_until', 'moderation_reason',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'two_factor_secret'         => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at'   => 'datetime',
            'two_factor_last_step'      => 'integer',
            'email_verified_at'  => 'datetime',
            'last_login_at'      => 'datetime',
            'suspended_until'    => 'datetime',
            'password'           => 'hashed',
            'total_spent'        => 'decimal:2',
            'pointsmax_programs' => 'array',
            'must_change_password' => 'boolean',
            'preferences'        => 'array',
        ];
    }

    // ─── Account Preferences ─────────────────────────────────────────────

    public const NEWSLETTER_FREQUENCIES = ['daily', 'twice_week', 'weekly', 'never'];

    /**
     * What an account is set to until its owner chooses otherwise: every e-mail
     * opt-in is off. Consent is given by the guest, never assumed.
     */
    public const SUBSCRIPTION_DEFAULTS = [
        'save_card'            => false,
        'booking_assist'       => false,
        'promo_emails'         => false,
        'trip_offers'          => false,
        'newsletter_frequency' => 'never',
    ];

    /** The guest's saved choices on top of the defaults. */
    public function subscriptionPreferences(): array
    {
        $saved = array_intersect_key((array) ($this->preferences ?? []), self::SUBSCRIPTION_DEFAULTS);

        return array_merge(self::SUBSCRIPTION_DEFAULTS, $saved);
    }

    /** Marketing e-mail topics a guest can opt into, and the preference that holds each. */
    public const MARKETING_TOPICS = ['promo_emails', 'trip_offers', 'newsletter_frequency'];

    /**
     * Whether this account may be sent marketing on a topic. Only an explicit opt-in counts;
     * a blocked account, or one without a usable address, gets none.
     */
    public function acceptsMarketing(string $topic): bool
    {
        if (! in_array($topic, self::MARKETING_TOPICS, true)
            || ! filter_var($this->email, FILTER_VALIDATE_EMAIL)
            || (method_exists($this, 'isBlocked') && $this->isBlocked())) {
            return false;
        }

        $value = $this->subscriptionPreferences()[$topic] ?? null;

        return $topic === 'newsletter_frequency'
            ? in_array($value, self::NEWSLETTER_FREQUENCIES, true) && $value !== 'never'
            : $value === true;
    }

    /** Withdraw consent for one topic (unsubscribe link, one-click header). */
    public function optOutOfMarketing(string $topic): void
    {
        if (! in_array($topic, self::MARKETING_TOPICS, true)) {
            return;
        }

        $this->preferences = array_merge($this->preferences ?? [], [
            $topic => $topic === 'newsletter_frequency' ? 'never' : false,
        ]);
        $this->save();
    }

    // ─── Vendor list ─────────────────────────────────────────────────────

    protected static function booted(): void
    {
        static::saved(function (self $user): void {
            if ($user->role === 'vendor' && ! $user->trashed() && ($user->wasRecentlyCreated || $user->wasChanged(['role', 'email', 'deleted_at']))) {
                Tenant::linkTo($user);
            }
        });
    }

    public function tenant(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Tenant::class);
    }

    /** @return list<string> keys of config/vendor-menus.php an admin switched off for this vendor */
    public function vendorMenusOff(): array
    {
        return $this->isVendor() ? ($this->tenant?->menus_off ?? []) : [];
    }

    // ─── Role Helpers ────────────────────────────────────────────────────

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isVendor(): bool
    {
        return $this->role === 'vendor';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isBanned(): bool
    {
        return $this->status === 'banned';
    }

    /** Banned or currently suspended: the account may not sign in or act. */
    public function isBlocked(): bool
    {
        return $this->isBanned() || $this->isSuspended();
    }

    /** A time-boxed suspension; it lifts itself when the date passes. */
    public function isSuspended(): bool
    {
        return $this->suspended_until !== null && $this->suspended_until->isFuture();
    }

    // ─── Accessors ────────────────────────────────────────────────────────

    /** Role badge color for admin UI */
    public function getRoleBadgeColorAttribute(): string
    {
        return match($this->role) {
            'super_admin' => '#7367f0',
            'admin'       => '#1890ff',
            'vendor'      => '#28c76f',
            default       => '#8c8c8c',
        };
    }

    /** Status badge class */
    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            'active'   => 'confirmed',
            'inactive' => 'pending',
            'banned'   => 'cancelled',
            default    => 'pending',
        };
    }

    /** Avatar URL with fallback to UI Avatars */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return str_starts_with($this->avatar, 'http') ? $this->avatar
                : asset('storage/' . $this->avatar);
        }
        $initial = urlencode(substr($this->name, 0, 2));
        return "https://ui-avatars.com/api/?name={$initial}&background=1890ff&color=fff&size=40&rounded=true";
    }

    // ─── Relationships ────────────────────────────────────────────────────

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'vendor_id');
    }

    /** The employee record of a staff account; also a removed one, so that removing it cannot widen access. */
    public function staffMember(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(StaffMember::class)->withTrashed()->with('role');
    }

    /** Trip Board profile and admin controls; exists once the member posted a trip. */
    public function tripOrganizer(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TripOrganizer::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeVendors($query)
    {
        return $query->where('role', 'vendor');
    }

    public function scopeCustomers($query)
    {
        return $query->where('role', 'customer');
    }

    public function scopeAdmins($query)
    {
        return $query->whereIn('role', ['admin', 'super_admin']);
    }

    // ─── Track Login ──────────────────────────────────────────────────────

    public function recordLogin(string $ip): void
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ]);
    }
}
