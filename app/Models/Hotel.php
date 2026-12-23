<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hotel extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'code',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'currency',
        'tax_percentage',
        'service_charge_percentage',
        'check_in_time',
        'check_out_time',
        'sync_api_key',
        'sync_webhook_secret',
        'is_active',
        'subscription_plan',
        'subscription_status',
        'subscription_expires_at',
        'monthly_fee',
        'prime_booking_property_id',
        'is_subscription_locked',
        'modules',
        'menus_off',
        'archived_at',
        'availability_synced_at',
        'domain',
        'bin_number',
        'star_rating',
    ];

    protected $hidden = ['sync_api_key', 'sync_webhook_secret'];

    protected $casts = [
        'tax_percentage' => 'decimal:2',
        'service_charge_percentage' => 'decimal:2',
        'monthly_fee' => 'decimal:2',
        'is_active' => 'boolean',
        'is_subscription_locked' => 'boolean',
        'subscription_expires_at' => 'datetime',
        'archived_at' => 'datetime',
        'domain_ready_at' => 'datetime',
        'availability_synced_at' => 'datetime',
        'modules' => 'array',
        'menus_off' => 'array',
        'star_rating' => 'integer',
    ];

    protected static function booted(): void
    {
        // A new address has to prove itself first.
        static::saving(function (Hotel $hotel) {
            if ($hotel->isDirty('domain')) {
                $hotel->domain_ready_at = null;
            }
        });
    }

    /** A full link for this hotel, on its own address when that works. Never taken from the request. */
    public function link(string $route, array $parameters = []): string
    {
        $base = $this->domain && $this->domain_ready_at ? 'https://'.$this->domain : rtrim(config('app.url'), '/');

        return $base.route($route, $parameters, false);
    }

    /** Is this module switched on for the hotel? Prime Booking decides; no list means all. */
    public function hasModule(string $module): bool
    {
        return $module === 'core' || $this->modules === null || in_array($module, $this->modules, true);
    }

    /** Is this single menu (a key of pms.menus) open for the hotel? */
    public function hasMenu(string $menu): bool
    {
        return $this->hasModule(config('pms.menus')[$menu]['module'] ?? '') && ! in_array($menu, $this->menus_off ?? [], true);
    }

    public function isSubscriptionActive(): bool
    {
        if ($this->is_subscription_locked || ! $this->is_active || $this->archived_at) {
            return false;
        }

        if (in_array($this->subscription_status, ['EXPIRED', 'SUSPENDED'])) {
            return false;
        }

        if ($this->subscription_expires_at && $this->subscription_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /** Whole days left after today; 0 on the last day, below 0 when it has ended, null without an end date. */
    public function daysUntilExpiry(): ?int
    {
        return $this->subscription_expires_at
            ? (int) today()->diffInDays($this->subscription_expires_at->copy()->startOfDay(), false) : null;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function ratePlans(): HasMany
    {
        return $this->hasMany(RatePlan::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function folios(): HasMany
    {
        return $this->hasMany(Folio::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function housekeepingTasks(): HasMany
    {
        return $this->hasMany(HousekeepingTask::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function syncEvents(): HasMany
    {
        return $this->hasMany(SyncEvent::class);
    }
}
