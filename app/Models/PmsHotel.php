<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A hotel's account in Prime PMS, opened and controlled by a super admin. */
class PmsHotel extends Model
{
    use SoftDeletes;

    public const DRAFT  = 'draft';
    public const OPEN   = 'open';
    public const CLOSED = 'closed';

    protected $fillable = [
        'code', 'property_id', 'state', 'name', 'star_rating', 'email', 'phone', 'address', 'city',
        'owner_name', 'owner_email', 'owner_phone', 'plan', 'subscription_status', 'monthly_fee', 'expires_on',
        'modules', 'tax_percentage', 'service_charge_percentage', 'notes', 'last_error', 'remote', 'remote_checked_at',
        'domain', 'package_id', 'menus_off', 'rooms_pending', 'availability_version', 'availability_received_at', 'opened_at', 'created_by',
    ];

    protected $casts = [
        'star_rating'               => 'integer',
        'monthly_fee'               => 'decimal:2',
        'expires_on'                => 'date',
        'modules'                   => 'array',
        'menus_off'                 => 'array',
        'tax_percentage'            => 'decimal:2',
        'service_charge_percentage' => 'decimal:2',
        'remote'                    => 'array',
        'remote_checked_at'         => 'datetime',
        'rooms_pending'             => 'boolean',
        'availability_version'      => 'integer',
        'availability_received_at'  => 'datetime',
        'opened_at'                 => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PmsDocument::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PmsPayment::class)->latest('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(PmsBooking::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(PmsPackage::class);
    }

    /** "https://www.Hotel.com/login" typed or pasted by a person becomes "hotel.com". */
    public static function cleanDomain(?string $typed): ?string
    {
        $host = mb_strtolower(trim((string) $typed));
        $host = preg_replace(['#^[a-z]+://#', '#[/?\#].*$#s', '#^www\.#', '#\.$#'], '', $host);
        if ($host !== '' && ! mb_check_encoding($host, 'ASCII') && function_exists('idn_to_ascii')) {
            $host = idn_to_ascii($host) ?: $host;
        }

        return $host === '' ? null : $host;
    }

    /** Whole days left after today; 0 on the last day, below 0 when locked, null without an end date. */
    public function daysLeft(): ?int
    {
        return $this->expires_on ? (int) \Illuminate\Support\Carbon::parse(site_today())->diffInDays($this->expires_on->toDateString(), false) : null;
    }

    /** Open here, but its staff cannot work: suspended by us or past its last day. */
    public function isLocked(): bool
    {
        return $this->state === self::OPEN && (in_array($this->subscription_status, ['SUSPENDED', 'EXPIRED'], true) || ($this->daysLeft() ?? 0) < 0);
    }

    public function scopeLocked(Builder $query): Builder
    {
        return $query->open()->where(fn ($q) => $q->whereIn('subscription_status', ['SUSPENDED', 'EXPIRED'])->orWhere('expires_on', '<', site_today()));
    }

    /** One number of the hotel's use of the PMS as last read; null when never read. */
    public function usage(string $key): int|string|null
    {
        return $this->remote['usage'][$key] ?? null;
    }

    public static function fileSize(int|string|null $bytes): string
    {
        return (int) $bytes < 1048576 ? number_format(ceil((int) $bytes / 1024)) . ' KB' : number_format((int) $bytes / 1048576, 1) . ' MB';
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('state', self::OPEN);
    }

    public static function forProperty(?int $propertyId): ?self
    {
        return $propertyId ? self::open()->where('property_id', $propertyId)->first() : null;
    }

    /** @return list<string> labels of papers that are expected but have no accepted or waiting upload */
    public function missingDocuments(): array
    {
        $have = $this->documents->where('status', '!=', PmsDocument::REJECTED)->pluck('type')->all();

        return collect(config('pms.documents'))
            ->filter(fn (array $d, string $type) => $d['expected'] && ! in_array($type, $have, true))
            ->pluck('label')->values()->all();
    }
}
