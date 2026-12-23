<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    public const TYPE_STANDARD     = 'standard';
    public const TYPE_DELUXE       = 'deluxe';
    public const TYPE_SUPER_DELUXE = 'super_deluxe';
    public const TYPE_SUITE        = 'suite';

    protected static function booted(): void
    {
        static::saved(function (Room $room) {
            if ($room->wasChanged('total_rooms')) {
                RoomAvailability::where('room_id', $room->id)
                    ->where('available_qty', '>', (int) $room->total_rooms)
                    ->update(['available_qty' => (int) $room->total_rooms]);
            }

            if ($room->property_id) {
                Property::where('id', $room->property_id)->update(['updated_at' => now()]);
            }
        });

        static::deleted(function (Room $room) {
            if ($room->property_id) {
                Property::where('id', $room->property_id)->update(['updated_at' => now()]);
            }
        });
    }

    protected $fillable = [
        'property_id',
        'name',
        'description',
        'room_type',
        'capacity',
        'max_guests',
        'max_adults',
        'max_children',
        'room_size_sqm',
        'bed_type',
        'price_per_night',
        'original_price',
        'total_rooms',
        'available_rooms',
        'breakfast_included',
        'rate_inclusions',
        'free_cancellation',
        'cancellation_policy',
        'facilities',
        'amenities',
        'images',
        'view_type',
        'bathroom_count',
        'bathroom_features',
        'smoking_policy',
        'balcony_type',
        'extra_bed_allowed',
        'max_extra_beds',
        'max_baby_cots',
        'status',
    ];

    public function setCapacityAttribute($value): void
    {
        $this->attributes['max_guests'] = (int)$value;
        $this->attributes['max_adults'] = (int)$value;
    }

    public function setRoomTypeAttribute($value): void
    {
        if (empty($this->attributes['name'])) {
            $this->attributes['name'] = $value;
        }
    }

    public function setAvailableRoomsAttribute($value): void
    {
        if (!isset($this->attributes['total_rooms'])) {
            $this->attributes['total_rooms'] = (int)$value;
        }
    }

    public function setAmenitiesAttribute($value): void
    {
        $this->attributes['facilities'] = is_array($value) ? json_encode($value) : $value;
    }

    protected $casts = [
        'original_price'     => 'decimal:2',
        'facilities' => 'array',
        'images' => 'array',
        'bathroom_features' => 'array',
        'breakfast_included' => 'boolean',
        'rate_inclusions' => 'array',
        'ical_synced_at' => 'datetime',
        'free_cancellation' => 'boolean',
        'extra_bed_allowed' => 'boolean',
        'max_extra_beds' => 'integer',
        'max_baby_cots' => 'integer',
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function availabilities()
    {
        return $this->hasMany(RoomAvailability::class);
    }

    /**
     * What stops this room type from being sold. Empty = it can be put on sale.
     * Price, who fits, how many exist, what the bed is and one photo: the facts a
     * guest needs to choose the room and the hotel needs to honour the booking.
     *
     * @return list<string>
     */
    public function sellingBlockers(): array
    {
        $checks = [
            'Price per night'   => (float) $this->price_per_night >= 1,
            'Maximum adults'    => (int) $this->max_adults >= 1,
            'Number of rooms'   => (int) $this->total_rooms >= 1,
            'Bed type'          => trim((string) $this->bed_type) !== '',
            'At least 1 photo'  => $this->images !== [],
        ];

        // Admin let this one hotel sell with who-fits and bed left blank, so the gaps stay visible.
        if ($this->property?->allow_incomplete_rooms) {
            unset($checks['Maximum adults'], $checks['Bed type']);
        }

        return array_keys(array_filter($checks, fn ($ok) => !$ok));
    }

    /**
     * Why this room type must not be deleted, or null when it may be. A room that has been
     * booked keeps its reservations readable; it is set to inactive instead.
     */
    public function deletionBlocker(): ?string
    {
        $bookings = Booking::where('room_id', $this->id)->count();

        return $bookings > 0
            ? "\"{$this->name}\" has {$bookings} reservation(s) on record, so it cannot be deleted. Set the room to inactive instead: it is no longer sold and its bookings stay complete."
            : null;
    }

    public function ratePlans()
    {
        return $this->hasMany(RoomRatePlan::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeRatePlans()
    {
        return $this->ratePlans()->where('status', 'active');
    }

    /**
     * Scope for active rooms only
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Formatted Size in Square Meters & Feet
     */
    public function getFormattedSizeAttribute(): string
    {
        $sqm = (int) $this->room_size_sqm;
        if ($sqm <= 0) {
            return '—';   // size not entered by the admin/vendor
        }
        $sqft = round($sqm * 10.764);
        return "{$sqm} m²/{$sqft} ft²";
    }

    /**
     * Primary Room Image URL resolved via CDN / MediaService.
     */
    public function getImageUrlAttribute(): string
    {
        $first = is_array($this->images) && !empty($this->images) ? $this->images[0] : null;
        return media_url($first, $this->property?->image_url ?? null);
    }

    /**
     * All Room Gallery URLs resolved via CDN / MediaService.
     */
    public function getGalleryUrlsAttribute(): array
    {
        $list = is_array($this->images) ? $this->images : [];
        return array_map(fn($img) => media_url($img), $list);
    }

    /**
     * Images attribute accessor: ensures all room image paths are resolved to fully-qualified CDN / media URLs.
     */
    public function getImagesAttribute($value): array
    {
        $arr = is_string($value) ? (json_decode($value, true) ?: []) : (is_array($value) ? $value : []);
        return array_values(array_filter(array_map(fn($img) => media_url($img), $arr)));
    }
}
