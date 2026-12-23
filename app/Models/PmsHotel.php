<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A hotel's account in Prime PMS, opened and controlled by a super admin. */
class PmsHotel extends Model
{
    public const DRAFT  = 'draft';
    public const OPEN   = 'open';
    public const CLOSED = 'closed';

    protected $fillable = [
        'code', 'property_id', 'state', 'name', 'star_rating', 'email', 'phone', 'address', 'city',
        'owner_name', 'owner_email', 'owner_phone', 'plan', 'subscription_status', 'monthly_fee', 'expires_on',
        'modules', 'tax_percentage', 'service_charge_percentage', 'notes', 'last_error', 'remote', 'remote_checked_at',
        'rooms_pending', 'availability_version', 'availability_received_at', 'opened_at', 'created_by',
    ];

    protected $casts = [
        'star_rating'               => 'integer',
        'monthly_fee'               => 'decimal:2',
        'expires_on'                => 'date',
        'modules'                   => 'array',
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
