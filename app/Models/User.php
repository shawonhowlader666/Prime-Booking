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
        'google_id', 'currency_preference', 'prime_miles', 'pointsmax_programs', 'remember_token',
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
        ];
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
