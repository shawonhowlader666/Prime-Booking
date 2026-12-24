<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Property Model — Enterprise Grade
 *
 * Design principles applied:
 *  1. Strict typing (declare(strict_types=1))
 *  2. Explicit $fillable (never use $guarded = [])
 *  3. Typed $casts (no magic string operations)
 *  4. Query Scopes for every reusable WHERE clause
 *  5. Accessors via PHP 8 attribute syntax
 *  6. Relationships always typed with return types
 *  7. Model events in booted() — never in controller
 *  8. No business logic in model (belongs in Service/Repository)
 *
 * @property int         $id
 * @property int|null    $vendor_id
 * @property int|null    $location_id
 * @property string      $name
 * @property string      $slug
 * @property string      $type
 * @property string|null $city
 * @property int|null    $star_rating
 * @property float|null  $rating_score
 * @property int         $total_reviews
 * @property string|null $address
 * @property string|null $description
 * @property float       $price_per_night
 * @property float|null  $original_price
 * @property string|null $primary_image
 * @property string|null $video_url
 * @property float       $commission_rate
 * @property array|null  $images
 * @property array|null  $amenities
 * @property bool        $is_featured
 * @property string      $status
 */
class Property extends Model
{
    use HasFactory;

    // ─── ACTIVE STATUSES ─────────────────────────────────────────────────
    // ─── ACTIVE STATUSES ─────────────────────────────────────────────────
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_PENDING   = 'pending';
    public const STATUS_REJECTED  = 'rejected';
    public const STATUS_INACTIVE  = 'inactive';

    /** Statuses that are considered "live" and visible to guests. */
    public const LIVE_STATUSES = [self::STATUS_ACTIVE, self::STATUS_PUBLISHED];

    // ─── PROPERTY TYPES ──────────────────────────────────────────────────
    public const TYPE_HOTEL     = 'hotel';
    public const TYPE_RESORT    = 'resort';
    public const TYPE_APARTMENT = 'apartment';
    public const TYPE_VILLA     = 'villa';
    public const TYPE_HOMESTAY  = 'homestay';
    public const TYPE_COTTAGE   = 'cottage';

    /** @var list<string> */
    protected $fillable = [
        'vendor_id', 'location_id', 'name', 'slug', 'type',
        'city', 'star_rating', 'rating_score', 'rating', 'total_reviews',
        'address', 'description', 'price_per_night', 'original_price',
        'primary_image', 'featured_image', 'image', 'video_url', 'commission_rate',
        'images', 'amenities', 'is_featured', 'status',
        'rooms_left', 'no_credit_card_required', 'location_score',
        'nearest_landmark', 'nearby_places', 'free_cancellation', 'pay_at_hotel',
        'latitude', 'longitude', 'map_embed_url', 'postal_code',
        'checkin_time', 'checkout_time', 'contact_phone', 'contact_email', 'house_rules',
        'total_floors', 'total_rooms_count', 'year_built', 'languages_spoken', 'pets_policy',
        'rejection_reason', 'approved_at', 'rejected_at', 'cancellation_policy',
        'feature_snippet', 'ribbon_badge', 'is_sold_out', 'admin_suspended_at',
        // Guest facts (full hotel content set): see Property::FACT_CHOICES
        'checkin_until', 'checkout_from', 'smoking_policy', 'payment_methods', 'deposit_policy',
        'children_allowed', 'infants_allowed', 'min_guest_age', 'infant_age_until', 'child_age_until',
        'child_price_rules', 'extra_bed_price', 'baby_cot_price',
        'city_center_distance_km', 'nearest_airport', 'airport_distance_km', 'airport_travel_minutes',
        'airport_transfer', 'airport_transfer_fee', 'breakfast', 'breakfast_charge', 'breakfast_types',
        'breakfast_from', 'breakfast_until', 'restaurants_count', 'bars_count', 'parking', 'parking_location',
        'parking_fee', 'internet', 'year_renovated', 'room_voltage', 'is_preferred',
        'area', 'couple_policy', 'id_required', 'vat_percent', 'service_charge_percent', 'accessibility',
        'card_hidden', 'card_deal_badge',
        'external_rating_source', 'external_rating_score', 'external_rating_label', 'external_rating_count', 'external_rating_url',
        'allow_incomplete_rooms',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'images'                  => 'array',
        'amenities'               => 'array',
        'languages_spoken'        => 'array',
        'nearby_places'           => 'array',
        'is_featured'             => 'boolean',
        'is_sold_out'             => 'boolean',
        'is_preferred'            => 'boolean',
        'children_allowed'        => 'boolean',
        'infants_allowed'         => 'boolean',
        'payment_methods'         => 'array',
        'accessibility'           => 'array',
        'card_hidden'             => 'array',
        'external_rating_score'   => 'decimal:1',
        'external_rating_count'   => 'integer',
        'allow_incomplete_rooms'  => 'boolean',
        'id_required'             => 'boolean',
        'vat_percent'             => 'decimal:2',
        'service_charge_percent'  => 'decimal:2',
        'breakfast_types'         => 'array',
        'child_price_rules'       => 'array',
        'extra_bed_price'         => 'decimal:2',
        'baby_cot_price'          => 'decimal:2',
        'airport_transfer_fee'    => 'decimal:2',
        'breakfast_charge'        => 'decimal:2',
        'parking_fee'             => 'decimal:2',
        'city_center_distance_km' => 'decimal:2',
        'airport_distance_km'     => 'decimal:2',
        'min_guest_age'           => 'integer',
        'infant_age_until'        => 'integer',
        'child_age_until'         => 'integer',
        'airport_travel_minutes'  => 'integer',
        'restaurants_count'       => 'integer',
        'bars_count'              => 'integer',
        'year_renovated'          => 'integer',
        'room_voltage'            => 'integer',
        'price_per_night'         => 'decimal:2',
        'original_price'          => 'decimal:2',
        'rating_score'            => 'decimal:1',
        'commission_rate'         => 'decimal:2',
        'total_reviews'           => 'integer',
        'total_floors'            => 'integer',
        'total_rooms_count'       => 'integer',
        'year_built'              => 'integer',
        'star_rating'             => 'integer',
        'rooms_left'              => 'integer',
        'no_credit_card_required' => 'boolean',
        'location_score'          => 'decimal:1',
        'free_cancellation'       => 'boolean',
        'pay_at_hotel'            => 'boolean',
        'approved_at'             => 'datetime',
        'rejected_at'             => 'datetime',
        'admin_suspended_at'      => 'datetime',
    ];

    /** Columns safe to select in list queries (avoids SELECT * on wide table). */
    public const LIST_COLUMNS = [
        'id', 'name', 'slug', 'type', 'city', 'area', 'address', 'nearest_landmark',
        'latitude', 'longitude',
        'star_rating', 'rating_score', 'total_reviews',
        'price_per_night', 'original_price',
        'primary_image', 'images', 'video_url',
        'rooms_left', 'location_score', 'free_cancellation', 'no_credit_card_required',
        'amenities', 'is_featured', 'status',
        'feature_snippet', 'ribbon_badge', 'is_sold_out', 'is_preferred',
        'card_hidden', 'card_deal_badge', 'approved_at', 'created_at',
        'external_rating_source', 'external_rating_score', 'external_rating_label', 'external_rating_count', 'external_rating_url',
    ];

    /**
     * Parts of the search result card the owner can switch off (key => form label).
     * All are shown unless the key is in card_hidden. Each part still shows only when its data is real.
     */
    public const CARD_PARTS = [
        'top_banner'      => 'Top bar on the first result when the guest searched this hotel by name',
        'star_type'       => 'Star rating and type ("5-star Resort")',
        'feature_line'    => 'Card highlight line',
        'still_available' => '"X still available" (rooms left for the dates)',
        'booked_today'    => '"Booked X times today" (real bookings)',
        'ribbon_badge'    => 'Ribbon badge',
        'sea_view'        => '"Sea View" badge (a room with a sea view)',
        'best_price'      => '"Best price for N-star properties"',
        'deal_badge'      => 'Deal badge',
        'highlights'      => 'Highlights row (top facilities)',
        'review_score'    => 'Review score',
        'location_score'  => 'Location score',
        'new_listing'     => '"New to Prime Booking" (listed in the last 90 days)',
        'strike_price'    => 'Price before discount, crossed out',
        'free_cancel'     => '"+ FREE CANCELLATION"',
    ];

    // ─── MODEL EVENTS ────────────────────────────────────────────────────

    protected static function booted(): void
    {
        // Only the slug is generated. Coordinates, prices and every other detail are
        // entered by the admin or vendor; nothing is guessed from the city name.
        static::creating(function (self $property): void {
            if (empty($property->slug)) {
                $property->slug = static::generateUniqueSlug($property->name);
            }
            // A new listing starts at the platform's default commission (Admin → Settings), never the
            // database column default. A rate given for this listing (admin form, approval) is kept.
            if ($property->commission_rate === null || $property->commission_rate === '') {
                $property->commission_rate = \App\Services\AccountingService::defaultCommissionRate();
            }
        });

        static::saved(function (): void {
            \Illuminate\Support\Facades\Cache::flush();
        });

        static::deleted(function (): void {
            \Illuminate\Support\Facades\Cache::flush();
        });
    }

    /** Photos a listing needs, cover included, before it may go live. */
    public const MIN_LIVE_PHOTOS = 5;

    /**
     * What stops this listing from going live. Empty = it may be published.
     *
     * The hard minimum a guest needs to book with confidence and the hotel needs to honour
     * the booking: who and where the hotel is, how to reach it, when guests arrive and leave,
     * photos, and at least one room that can actually be sold. Everything else is a soft
     * gap shown by the completeness score, never a blocker.
     *
     * @return list<string>
     */
    public function publishBlockers(): array
    {
        $photos = $this->primary_image ? [(string) $this->primary_image] : [];
        foreach (is_array($this->images) ? $this->images : [] as $img) {
            $url = is_array($img) ? ($img['url'] ?? null) : $img;
            if (is_string($url) && $url !== '') {
                $photos[] = $url;
            }
        }
        $photoCount = count(array_unique($photos));

        $checks = [
            'Property name'                                   => trim((string) $this->name) !== '',
            'City'                                            => trim((string) $this->city) !== '',
            'Street address'                                  => trim((string) $this->address) !== '',
            'Reservation phone'                               => trim((string) $this->contact_phone) !== '',
            'Check-in time'                                   => !empty($this->checkin_time),
            'Check-out time'                                  => !empty($this->checkout_time),
            'Cover photo'                                     => !empty($this->primary_image),
            'At least ' . self::MIN_LIVE_PHOTOS . " photos (now {$photoCount})" => $photoCount >= self::MIN_LIVE_PHOTOS,
            'At least one room ready to sell (price, guests, number of rooms, bed type and a photo)'
                                                              => $this->hasSellableRoom(),
        ];

        return array_keys(array_filter($checks, fn ($ok) => !$ok));
    }

    /**
     * At least one active room passes Room::sellingBlockers().
     *
     * Each room is handed this very property, so the room's check reads the hotel's
     * settings as they are on this instance (also an unsaved preview) and does not
     * run one more query per room.
     */
    public function hasSellableRoom(): bool
    {
        return $this->rooms()->get()
            ->each(fn (Room $r) => $r->setRelation('property', $this))
            ->contains(fn (Room $r) => $r->status === 'active' && $r->sellingBlockers() === []);
    }

    /**
     * Why this property must not be deleted, or null when it may be.
     *
     * Deleting is permanent: its reservations lose their hotel (the link becomes empty) and
     * drop out of the owner's statement and balance, while payouts already made stay. A
     * property that has ever been booked, or has ledger entries, is switched off instead.
     */
    public function deletionBlocker(): ?string
    {
        $bookings = Booking::where('property_id', $this->id)->count();
        if ($bookings > 0) {
            return "\"{$this->name}\" has {$bookings} reservation(s) on record. Deleting it would remove them from the accounts and from the owner's statement. Deactivate the property instead: it leaves the website and keeps its history.";
        }
        if (AccountingLedger::where('property_id', $this->id)->exists()) {
            return "\"{$this->name}\" has entries in the accounting ledger. Deactivate the property instead of deleting it.";
        }

        return null;
    }

    public function canGoLive(): bool
    {
        return $this->publishBlockers() === [];
    }

    /** One sentence for an error flash: why this listing cannot go live yet. */
    public function publishBlockersMessage(): string
    {
        return '"' . $this->name . '" cannot go live yet. Missing: ' . implode('; ', $this->publishBlockers()) . '.';
    }

    /** Lowest nightly price among active rooms, or null when no room is on sale (the listing is not bookable). */
    public function cheapestRoomPrice(): ?float
    {
        $min = $this->rooms()->where('status', 'active')->where('price_per_night', '>', 0)->min('price_per_night');

        return $min === null ? null : (float) $min;
    }

    /** Generate a unique slug by appending a random suffix to avoid collisions. */
    private static function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    // ─── RELATIONSHIPS ────────────────────────────────────────────────────

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id')->withTrashed();
    }

    /** Rooms ordered cheapest first (always use this, never rooms() without order). */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('price_per_night');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    // ─── ACCESSORS (PHP 8+ attribute syntax) ─────────────────────────────

    /** Primary display image with a reliable fallback and CDN resolution. */
    public function getImageUrlAttribute(): string
    {
        return media_url(
            $this->primary_image,
            '/images/placeholder-hotel.svg'
        );
    }

    /** Array of all gallery images resolved via CDN / MediaService. */
    public function getGalleryUrlsAttribute(): array
    {
        // Gallery entries are stored either as plain paths or as categorized
        // objects: {"url": "...", "category": "...", "title": "..."}.
        $list = [];
        foreach (is_array($this->images) ? $this->images : [] as $img) {
            $path = is_array($img) ? ($img['url'] ?? $img['path'] ?? $img['src'] ?? null) : $img;
            if (is_string($path) && $path !== '') {
                $list[] = $path;
            }
        }

        if (empty($list) && $this->primary_image) {
            $list = [$this->primary_image];
        }

        return array_map(fn (string $img) => media_url($img), $list);
    }

    /** Discount percentage off original price. Null if no discount. */
    public function getDiscountPercentAttribute(): ?int
    {
        if ($this->original_price && $this->original_price > $this->price_per_night) {
            return (int) round((1 - $this->price_per_night / $this->original_price) * 100);
        }
        return null;
    }

    /**
     * How complete the listing is compared with a full OTA hotel page, and what is missing.
     * Uses rooms_count / rooms_without_photos_count when the query loaded them.
     *
     * @return array{score: int, missing: list<string>}
     */
    public function getCompletenessAttribute(): array
    {
        $images = is_array($this->images) ? $this->images : [];
        $categorised = count(array_filter($images, fn ($i) => is_array($i) && !empty($i['category'])));
        $checks = [
            'Cover photo'                    => !empty($this->primary_image),
            'At least 25 photos'             => count($images) >= 25,
            'Photos sorted into categories'  => $images !== [] && $categorised === count($images),
            'Description (200+ characters)'  => mb_strlen(strip_tags((string) $this->description)) >= 200,
            'GPS location'                   => !empty($this->latitude) && !empty($this->longitude),
            "3+ nearby places"               => count((array) $this->nearby_places) >= 3,
            '10+ amenities'                  => count((array) $this->amenities) >= 10,
            'House rules'                    => trim((string) $this->house_rules) !== '',
            'Cancellation policy'            => trim((string) $this->cancellation_policy) !== '',
            'Contact phone'                  => trim((string) $this->contact_phone) !== '',
            'Child policy'                   => $this->children_allowed !== null,
            'Breakfast'                      => !empty($this->breakfast),
            'Parking'                        => !empty($this->parking),
            'Internet'                       => !empty($this->internet),
            'Airport transfer'               => !empty($this->airport_transfer),
            'Payment methods'                => count((array) $this->payment_methods) > 0,
            'At least one room type'         => (int) ($this->rooms_count ?? $this->rooms()->count()) > 0,
            'Photos for every room'          => (int) ($this->rooms_without_photos_count ?? 0) === 0,
        ];
        $missing = array_keys(array_filter($checks, fn ($ok) => !$ok));

        return [
            'score'   => (int) round((count($checks) - count($missing)) / count($checks) * 100),
            'missing' => $missing,
        ];
    }
    /** Star rating as Unicode stars string (e.g. "★★★★☆"). */
    public function getStarsAttribute(): string
    {
        $filled = (int) ($this->star_rating ?? 0);
        return str_repeat('★', $filled) . str_repeat('☆', max(0, 5 - $filled));
    }

    /** Cheapest room price. Falls back to property price_per_night if no rooms loaded. */
    public function getMinRoomPriceAttribute(): float
    {
        if ($this->relationLoaded('rooms') && $this->rooms->isNotEmpty()) {
            return (float) $this->rooms->min('price_per_night');
        }
        return (float) $this->price_per_night;
    }

    /** Human-readable rating label (Exceptional / Very Good / etc.) */
    public function getRatingLabelAttribute(): string
    {
        $score = (float) ($this->rating_score ?? 0);
        return match (true) {
            $score >= 9.5 => 'Exceptional',
            $score >= 9.0 => 'Superb',
            $score >= 8.5 => 'Fabulous',
            $score >= 8.0 => 'Very Good',
            $score >= 7.0 => 'Good',
            $score >= 6.0 => 'Pleasant',
            default       => 'No rating yet',
        };
    }

    /** Numeric rating accessor fallback to rating_score. */
    public function getRatingAttribute(): float
    {
        return (float) ($this->rating_score ?? 0);
    }

    /** Returns true if the property has a current discount. */
    public function getHasDiscountAttribute(): bool
    {
        return $this->original_price !== null
            && (float) $this->original_price > (float) $this->price_per_night;
    }

    public function setFeaturedImageAttribute($value): void
    {
        $this->attributes['primary_image'] = $value;
    }

    public function setImageAttribute($value): void
    {
        $this->attributes['primary_image'] = $value;
    }

    public function setRatingAttribute($value): void
    {
        $this->attributes['rating_score'] = $value;
    }

    /** Normalize city names to canonical standard names to prevent fragmentation */
    public function setCityAttribute($value): void
    {
        $val = trim((string)$value);
        if ($val === '') {
            $this->attributes['city'] = null;
            return;
        }

        $canonicalMap = [
            "cox's bazar"          => "Cox's Bazar",
            "coxs bazar"           => "Cox's Bazar",
            "coxs bazar sea beach" => "Cox's Bazar",
            "coxsbazar"            => "Cox's Bazar",
            "dhaka"                => "Dhaka",
            "dhaka city"           => "Dhaka",
            "sylhet"               => "Sylhet",
            "khulna"               => "Khulna",
            "chittagong"           => "Chittagong",
            "chattogram"           => "Chittagong",
            "sundarban"            => "Sundarban",
            "sundarbans"           => "Sundarban",
            "kuakata"              => "Kuakata",
            "bandarban"            => "Bandarban",
            "sajek"                => "Sajek",
            "sajek valley"         => "Sajek",
            "sreemangal"           => "Sreemangal",
            "rangamati"            => "Rangamati",
            "barisal"              => "Barishal",
            "barishal"             => "Barishal",
            "singapore"            => "Singapore",
            "kuala lumpur"         => "Kuala Lumpur",
        ];

        $lower = strtolower($val);
        $this->attributes['city'] = $canonicalMap[$lower] ?? ucwords($val);
    }

    // ─── QUERY SCOPES ─────────────────────────────────────────────────────
    // Every scope is typed and documented. Use these in all queries
    // instead of repeating where() conditions in controllers/repositories.

    /**
     * Only live (guest-visible, bookable) properties. Always apply this first.
     * A listing is never live while its owner is banned, suspended, archived (deleted)
     * or no longer a vendor (demoted to customer), whatever its own status says; lifting
     * the restriction brings it back unchanged. Platform-owned listings (no vendor) are unaffected.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::LIVE_STATUSES)
            ->whereDoesntHave('vendor', fn (Builder $vendor) => $vendor->where(fn (Builder $owner) => $owner
                ->where('status', 'banned')
                ->orWhere('role', 'customer')
                ->orWhereNotNull('deleted_at')
                ->orWhere('suspended_until', '>', now())));
    }

    /** True when an admin took the listing offline; only an admin may bring it back. */
    public function isSuspendedByAdmin(): bool
    {
        return $this->admin_suspended_at !== null;
    }

    /** Only featured properties. Implies active(). */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true)->active();
    }

    /** Filter by city (case-insensitive partial match). */
    public function scopeByCity(Builder $query, string $city): Builder
    {
        return $query->where('city', 'like', "%{$city}%");
    }

    /** Filter by property type. */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', 'like', "%{$type}%");
    }

    /** Filter by price range (inclusive). */
    public function scopePriceBetween(Builder $query, float $min, float $max): Builder
    {
        return $query->whereBetween('price_per_night', [$min, $max]);
    }

    /** Filter by minimum guest rating score. */
    public function scopeMinRating(Builder $query, float $min): Builder
    {
        return $query->where('rating_score', '>=', $min);
    }

    /** Filter by one or more star ratings. */
    public function scopeStarRatings(Builder $query, array $stars): Builder
    {
        return $query->whereIn('star_rating', array_map('intval', $stars));
    }

    /** Full keyword search across name, city, address, landmarks and location relationship. */
    public function scopeKeyword(Builder $query, string $keyword): Builder
    {
        $kw = trim($keyword);
        if ($kw === '') {
            return $query;
        }
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $kw);
        return $query->where(function (Builder $q) use ($escaped): void {
            $q->where('name',              'like', "%{$escaped}%")
              ->orWhere('city',             'like', "%{$escaped}%")
              ->orWhere('area',             'like', "%{$escaped}%")
              ->orWhere('address',          'like', "%{$escaped}%")
              ->orWhere('nearest_landmark', 'like', "%{$escaped}%")
              ->orWhereHas('location', function (Builder $lq) use ($escaped): void {
                  $lq->where('name',     'like', "%{$escaped}%")
                     ->orWhere('city',   'like', "%{$escaped}%")
                     ->orWhere('country','like', "%{$escaped}%");
              });
        });
    }

    /** Filter by amenity (JSON column contains check). */
    public function scopeHasAmenity(Builder $query, string $amenity): Builder
    {
        return $query->whereJsonContains('amenities', $amenity);
    }

    /** Sort by a validated sort key. Defaults to featured → rating. */
    public function scopeSortBy(Builder $query, string $sortKey): Builder
    {
        // Every order ends on id so pages never repeat or skip a hotel when values tie.
        return match ($sortKey) {
            'distance'   => $query->orderBy('distance_km')->orderBy('id'),
            'price_low'  => $query->orderBy('price_per_night')->orderBy('id'),
            'price_high' => $query->orderByDesc('price_per_night')->orderBy('id'),
            'rating'     => $query->orderByDesc('rating_score')->orderByDesc('total_reviews')->orderBy('id'),
            'newest'     => $query->orderByDesc('id'),
            // Best match: featured, then Prime Booking Preferred partners, then guest rating.
            default      => $query->orderByDesc('is_featured')->orderByDesc('is_preferred')->orderByDesc('rating_score')->orderByDesc('total_reviews')->orderBy('id'),
        };
    }

    /** Scope for vendor's own properties. */
    public function scopeForVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where('vendor_id', $vendorId);
    }

    /**
     * Spatial scope for searching properties near a GPS coordinate (Haversine formula).
     * Calculates distance in kilometers and aliases as distance_km.
     */
    public function scopeNearCoordinate(Builder $query, float $lat, float $lng, float $radiusKm = 30.0): Builder
    {
        // Safe Haversine formula with clamping between -1 and 1 to prevent floating-point DOMAIN errors in MySQL
        $haversine = "(6371 * acos(least(1.0, greatest(-1.0, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))))";

        return $query->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', 0)
            ->where('longitude', '!=', 0)
            ->selectRaw("{$haversine} AS distance_km", [$lat, $lng, $lat])
            ->whereRaw("{$haversine} <= ?", [$lat, $lng, $lat, $radiusKm])
            ->orderByRaw("{$haversine}", [$lat, $lng, $lat]);
    }

    /**
     * Spatial scope for searching properties within a viewport bounding box (Search as I move the map).
     * Uses composite (latitude, longitude) range for O(log N) indexed speed.
     */
    public function scopeInBoundingBox(Builder $query, float $northEastLat, float $northEastLng, float $southWestLat, float $southWestLng): Builder
    {
        $minLat = min($northEastLat, $southWestLat);
        $maxLat = max($northEastLat, $southWestLat);
        $minLng = min($northEastLng, $southWestLng);
        $maxLng = max($northEastLng, $southWestLng);

        return $query->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$minLat, $maxLat])
            ->whereBetween('longitude', [$minLng, $maxLng]);
    }

    /**
     * Calculate Haversine distance in kilometers between this property and a coordinate.
     */
    public function getDistanceTo(?float $targetLat, ?float $targetLng): ?float
    {
        if (!$targetLat || !$targetLng || !$this->latitude || !$this->longitude) {
            return null;
        }

        $earthRadiusKm = 6371;
        $dLat = deg2rad($targetLat - (float)$this->latitude);
        $dLng = deg2rad($targetLng - (float)$this->longitude);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad((float)$this->latitude)) * cos(deg2rad($targetLat)) *
             sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadiusKm * $c, 2);
    }

    /**
     * Format distance human-readably (e.g. "350 m" or "2.4 km").
     */
    public function getFormattedDistanceTo(?float $targetLat, ?float $targetLng): ?string
    {
        $dist = $this->getDistanceTo($targetLat, $targetLng);
        if ($dist === null) {
            return null;
        }

        if ($dist < 1.0) {
            return round($dist * 1000) . ' m';
        }
        return number_format($dist, 1) . ' km';
    }

    /**
     * States of the yes / no / paid facts. These are logic, not content: checkout offers
     * an airport-transfer or breakfast add-on only for "paid" (priced from the listing's
     * own fee) and the hotel page words each state. Labels are what the form shows.
     *
     * @var array<string, array<string, string>>
     */
    public const FACT_CHOICES = [
        // Bangladesh: many hotels admit unmarried couples only with proof, or not at all.
        'couple_policy'    => [
            'allowed'      => 'Unmarried couples welcome',
            'married_only' => 'Couples must show a marriage certificate',
            'not_allowed'  => 'Unmarried couples not allowed',
        ],
        'airport_transfer' => ['free' => 'Free airport transfer', 'paid' => 'Airport transfer for a fee', 'none' => 'No airport transfer'],
        'breakfast'        => ['free' => 'Free breakfast for every guest', 'paid' => 'Breakfast for a fee', 'none' => 'No breakfast'],
        'parking'          => ['free' => 'Free parking', 'paid' => 'Paid parking', 'none' => 'No parking'],
        'parking_location' => ['on_site' => 'On site', 'nearby' => 'Nearby'],
        'internet'         => [
            'free_all'    => 'Free Wi-Fi in all rooms and public areas',
            'free_rooms'  => 'Free Wi-Fi in rooms',
            'free_public' => 'Free Wi-Fi in public areas only',
            'paid'        => 'Wi-Fi for a fee',
            'none'        => 'No internet',
        ],
    ];

    /** "14:00" from any stored form: "14:00:00", "2:00 PM" (also with the narrow space some sources use). */
    public static function clock(?string $time): string
    {
        if (preg_match('/^(\d{1,2}):(\d{2}).*?([ap])m$/iu', trim((string) $time), $m)) {
            return sprintf('%02d:%s', $m[1] % 12 + (strtolower($m[3]) === 'p' ? 12 : 0), $m[2]);
        }

        return mb_substr((string) $time, 0, 5);
    }

    /**
     * The check-in window as the listing states it ("from 14:00 until 23:00"), or null when not stated.
     * Used by the hotel page, checkout, confirmations and e-mails, so every page shows the same times.
     */
    public function checkInText(): ?string
    {
        $from  = $this->checkin_time ? self::clock($this->checkin_time) : null;
        $until = $this->checkin_until ? self::clock($this->checkin_until) : null;

        return match (true) {
            $from !== null && $until !== null => "from {$from} until {$until}",
            $from !== null                    => "from {$from}",
            $until !== null                   => "until {$until}",
            default                           => null,
        };
    }

    /** The check-out window as the listing states it ("from 06:00 until 12:00"), or null when not stated. */
    public function checkOutText(): ?string
    {
        $from  = $this->checkout_from ? self::clock($this->checkout_from) : null;
        $until = $this->checkout_time ? self::clock($this->checkout_time) : null;

        return match (true) {
            $from !== null && $until !== null => "from {$from} until {$until}",
            $until !== null                   => "until {$until}",
            $from !== null                    => "from {$from}",
            default                           => null,
        };
    }

    /** Label of a fact's state, or null when the listing has not said. */
    public function factLabel(string $fact): ?string
    {
        $state = (string) ($this->{$fact} ?? '');

        return self::FACT_CHOICES[$fact][$state] ?? null;
    }

    /**
     * Child price rules as entered: [{from, to, price (null = free), note}], sorted by age.
     *
     * @return list<array{from: int, to: int, price: ?float, note: string}>
     */
    public function getChildPriceListAttribute(): array
    {
        $rows = [];
        foreach ((array) ($this->child_price_rules ?? []) as $r) {
            if (!is_array($r) || !isset($r['from'], $r['to'])) {
                continue;
            }
            $rows[] = [
                'from'  => (int) $r['from'],
                'to'    => (int) $r['to'],
                'price' => isset($r['price']) && $r['price'] !== null && $r['price'] !== '' ? (float) $r['price'] : null,
                'note'  => (string) ($r['note'] ?? ''),
            ];
        }
        usort($rows, fn ($a, $b) => $a['from'] <=> $b['from']);

        return $rows;
    }

    /** Categories offered for a nearby place, with the icon shown next to it. */
    public const NEARBY_CATEGORIES = [
        'landmark'  => 'fa-landmark',
        'beach'     => 'fa-umbrella-beach',
        'nature'    => 'fa-tree',
        'shopping'  => 'fa-bag-shopping',
        'dining'    => 'fa-utensils',
        'religious' => 'fa-building-columns',
        'transport' => 'fa-bus',
        'train'     => 'fa-train',
        'airport'   => 'fa-plane',
        'hospital'  => 'fa-hospital',
    ];

    /** Category guessed from a place name when the editor left it out. */
    public static function guessNearbyCategory(string $name): string
    {
        $n = strtolower($name);
        return match (true) {
            str_contains($n, 'airport')                                              => 'airport',
            str_contains($n, 'railway') || str_contains($n, 'train')                 => 'train',
            str_contains($n, 'bus') || str_contains($n, 'terminal') || str_contains($n, 'ghat') => 'transport',
            str_contains($n, 'beach') || str_contains($n, 'sea')                     => 'beach',
            str_contains($n, 'park') || str_contains($n, 'lake') || str_contains($n, 'forest') || str_contains($n, 'garden') || str_contains($n, 'waterfall') => 'nature',
            str_contains($n, 'mall') || str_contains($n, 'market') || str_contains($n, 'bazar') => 'shopping',
            str_contains($n, 'mosque') || str_contains($n, 'mazar') || str_contains($n, 'temple') || str_contains($n, 'church') => 'religious',
            str_contains($n, 'hospital') || str_contains($n, 'clinic')               => 'hospital',
            str_contains($n, 'restaurant') || str_contains($n, 'cafe')               => 'dining',
            default                                                                  => 'landmark',
        };
    }

    /**
     * Places near the hotel as entered by admin/vendor, nearest first.
     *
     * @return list<array{name: string, distance_km: ?float, distance: ?string, category: string, icon: string}>
     */
    public function getNearbyListAttribute(): array
    {
        $raw = $this->nearby_places;
        $places = [];
        foreach (is_array($raw) ? $raw : [] as $p) {
            $name = trim((string) ($p['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $km  = isset($p['distance_km']) && is_numeric($p['distance_km']) ? (float) $p['distance_km'] : null;
            $cat = (string) ($p['category'] ?? '');
            $cat = array_key_exists($cat, self::NEARBY_CATEGORIES) ? $cat : self::guessNearbyCategory($name);
            $places[] = [
                'name'        => $name,
                'distance_km' => $km,
                'distance'    => $km === null ? null : ($km < 1 ? round($km * 1000) . ' m' : number_format($km, 1) . ' km'),
                'category'    => $cat,
                'icon'        => self::NEARBY_CATEGORIES[$cat],
            ];
        }

        usort($places, fn ($a, $b) => ($a['distance_km'] ?? PHP_FLOAT_MAX) <=> ($b['distance_km'] ?? PHP_FLOAT_MAX));

        return $places;
    }

    /** Nearby places as editable text, one per line: "Name | 1.2 | category". */
    public function getNearbyPlacesTextAttribute(): string
    {
        return implode("\n", array_map(
            fn ($p) => $p['name'] . ' | ' . ($p['distance_km'] ?? '') . ' | ' . $p['category'],
            $this->nearby_list
        ));
    }

    /** Back-compat for the API resource: nearby places in the old {name, distance, icon} shape (admin-entered only). */
    public function getNearbyLandmarksListAttribute(): array
    {
        return array_map(fn ($p) => [
            'name'     => $p['name'],
            'distance' => $p['distance'],
            'icon'     => $p['icon'],
        ], $this->nearby_list);
    }

    /**
     * Guest category scores on the 10-point scale, averaged from approved reviews that
     * rated that category. A category nobody rated is left out (the page hides it).
     *
     * @return array<string, float>
     */
    public function getSubScoresAttribute(): array
    {
        if (!$this->exists) {
            return [];
        }

        return once(function () {
            $map = [
                'cleanliness'              => 'cleanliness_score',
                'location'                 => 'location_score',
                'service'                  => 'service_score',
                'facilities'               => 'facilities_score',
                'room_comfort_and_quality' => 'comfort_score',
                'value'                    => 'value_score',
            ];

            $select = [];
            foreach ($map as $key => $col) {
                $select[] = "AVG({$col}) as {$key}";
            }

            $row = \Illuminate\Support\Facades\DB::table('reviews')
                ->where('property_id', $this->id)
                ->where('status', 'approved')
                ->selectRaw(implode(', ', $select))
                ->first();

            $scores = [];
            foreach (array_keys($map) as $key) {
                $avg = $row?->{$key};
                if ($avg !== null) {
                    $scores[$key] = round(min(10.0, (float) $avg * 2), 1);
                }
            }

            // No guest has rated a category yet: there are no category scores to show.
            return $scores;
        });
    }

    /**
     * Travel time to the admin-entered nearby places that have a distance.
     * Walking at 80 m/min up to 1.2 km, otherwise driving at 24 km/h (2.5 min/km).
     *
     * @return list<array{category: string, icon: string, name: string, distance: string, time_est: string, mode: string}>
     */
    public function getProximityBreakdownAttribute(): array
    {
        $out = [];
        foreach ($this->nearby_list as $p) {
            if ($p['distance_km'] === null) {
                continue;
            }
            $walk = $p['distance_km'] <= 1.2;
            $mins = max(1, (int) round($walk ? $p['distance_km'] * 1000 / 80 : $p['distance_km'] * 2.5));
            $out[] = [
                'category' => $p['category'],
                'icon'     => 'fa-solid ' . $p['icon'] . ' text-primary',
                'name'     => $p['name'],
                'distance' => $p['distance'],
                'time_est' => $mins . ' ' . ($mins === 1 ? 'min' : 'mins') . ($walk ? ' walk' : ' drive'),
                'mode'     => $walk ? 'walking' : 'driving',
            ];
        }

        return array_slice($out, 0, 4);
    }





    /**
     * Curated Full Gallery Images with High-Res Fallbacks
     * @return list<string>
     */
    public function getGalleryImagesAttribute(): array
    {
        $primary = media_url($this->primary_image, '/images/placeholder-hotel.svg');
        $imgs = is_array($this->images) ? $this->images : (json_decode($this->images ?? '[]', true) ?: []);
        if (empty($imgs)) {
            // Only the hotel's own cover photo; never padded with pictures of other places.
            return [$primary];
        }
        return array_values(array_map(fn($img) => media_url(is_array($img) ? ($img['url'] ?? '') : $img), $imgs));
    }

    /**
     * Senior Engineering Architecture: Dynamic Pb-Parity Photo & Video Categorization.
     * Centralized on Property model to guarantee consistency across all views, APIs, and exports.
     * Supports structured objects with admin categories as well as smart URL analysis.
     *
     * @return array{all: list<array>, videos: list<array>, rooms: list<array>, property_views: list<array>, facilities: list<array>, dining: list<array>, other: list<array>}
     */
    public function getCategorizedGalleryAttribute(): array
    {
        // 1. Ensure rooms relation has images loaded
        if ($this->relationLoaded('rooms')) {
            $firstRoom = $this->rooms->first();
            if ($firstRoom && !array_key_exists('images', $firstRoom->getAttributes())) {
                $this->load('rooms');
            }
        } else {
            $this->load('rooms');
        }

        // Tab key => label from the admin "Photo categories" list ("Other" last).
        $tabLabels = app(\App\Services\Catalog\CatalogService::class)->galleryCategories();

        $galleryCategorized = ['all' => [], 'videos' => []];
        foreach (array_keys($tabLabels) as $tabKey) {
            $galleryCategorized[$tabKey] = [];
        }

        // 1. Official Video Tour
        // The listing's own uploaded video only. A Google Drive share page cannot play in a <video> tag,
        // so such links are skipped until the file is uploaded through admin/vendor.
        $propVideo = $this->video_url ?? ($this->video ?? null);
        if (is_string($propVideo) && str_contains($propVideo, 'drive.google.com')) {
            $propVideo = null;
        }
        if (!empty($propVideo)) {
            $firstImg = !empty($this->primary_image) ? media_url($this->primary_image) : asset('images/logo.png');
            $galleryCategorized['videos'][] = [
                'url' => media_url($propVideo),
                'poster' => $firstImg,
                'title' => $this->name . ' - Official Video Tour',
                'category' => 'Video',
                'cat_key' => 'videos',
                'type' => 'video'
            ];
        }

        $seenUrls = [];

        // 2. Rooms from $this->rooms (100% authentic room names and photos)
        if ($this->rooms && $this->rooms->isNotEmpty()) {
            foreach ($this->rooms as $r) {
                $rImgs = is_array($r->images) ? $r->images : (json_decode($r->images ?? '[]', true) ?: []);
                if (empty($rImgs) && !empty($r->primary_image)) {
                    $rImgs = [$r->primary_image];
                }
                foreach ($rImgs as $rImg) {
                    $cleanRImg = media_url($rImg, asset('images/logo.png'));
                    if (isset($seenUrls[$cleanRImg])) continue;
                    $seenUrls[$cleanRImg] = true;

                    $galleryCategorized['rooms'][] = [
                        'url' => $cleanRImg,
                        'title' => $r->name,
                        'category' => $tabLabels['rooms'],
                        'cat_key' => 'rooms',
                        'room_id' => (string)$r->id,
                        'room_name' => $r->name,
                        'type' => 'image'
                    ];
                }
            }
        }

        // 3. Property gallery images
        $rawImgs = is_array($this->images) ? $this->images : (json_decode($this->images ?? '[]', true) ?: []);
        if (!empty($this->primary_image)) {
            $hasPrimary = false;
            foreach ($rawImgs as $imgItem) {
                $u = is_array($imgItem) ? ($imgItem['url'] ?? '') : (string)$imgItem;
                if ($u === $this->primary_image) {
                    $hasPrimary = true;
                    break;
                }
            }
            if (!$hasPrimary) {
                array_unshift($rawImgs, [
                    'url' => $this->primary_image,
                    'category' => 'property_views',
                    'title' => $this->name . ' - Property Overview'
                ]);
            }
        }

        $genIdx = 0;
        foreach ($rawImgs as $gItem) {
            $gUrl = is_array($gItem) ? ($gItem['url'] ?? '') : (string)$gItem;
            if (empty($gUrl)) continue;

            $cleanGUrl = media_url($gUrl, asset('images/logo.png'));
            if (isset($seenUrls[$cleanGUrl])) continue;
            $seenUrls[$cleanGUrl] = true;

            // Priority A: Category assigned by admin/vendor (a key of the "Photo categories" list)
            if (is_array($gItem) && !empty($gItem['category'])) {
                $catKey = isset($tabLabels[$gItem['category']]) ? $gItem['category'] : 'property_views';
                $catLabel = $tabLabels[$catKey];
                $title = !empty($gItem['title']) ? $gItem['title'] : ($this->name . ' - ' . $catLabel);
            } else {
                // Priority C: Smart semantic keyword detection from URL / filename
                $urlLower = strtolower($gUrl);
                if (preg_match('/(restaurant|dining|cafe|buffet|breakfast|food|bar|coffee|kitchen|cocktail|menu)/i', $urlLower)) {
                    $catKey = 'dining';
                    $catLabel = 'Dining';
                    $title = $this->name . ' - Restaurant & Dining';
                } elseif (preg_match('/(pool|swimming|gym|fitness|spa|lobby|reception|lounge|hall|conference|meeting|garden|play|wellness|sauna|ballroom|elevator|parking|rooftop)/i', $urlLower)) {
                    $catKey = 'facilities';
                    $catLabel = 'Facilities';
                    $title = $this->name . ' - Facilities';
                } elseif (preg_match('/(room|bed|suite|deluxe|superior|standard|twin|king|bedroom)/i', $urlLower)) {
                    $catKey = 'rooms';
                    $catLabel = 'Rooms';
                    $title = $this->name . ' - Guest Room';
                } elseif (preg_match('/(view|balcony|sea|hill|exterior|building|facade|drone|outside|entrance|patio|aerial|beach|ocean|sunset|landscape|front)/i', $urlLower)) {
                    $catKey = 'property_views';
                    $catLabel = 'Property views';
                    $title = $this->name . ' - Property View';
                } else {
                    // Priority D: Balanced classification into other
                    $catKey = 'other';
                    $catLabel = 'Other';
                    $title = $this->name . ' - Gallery Photo';
                }
            }

            if (!isset($galleryCategorized[$catKey])) {
                $galleryCategorized[$catKey] = [];
            }

            $galleryCategorized[$catKey][] = [
                'url' => $cleanGUrl,
                'title' => $title,
                'category' => $catLabel,
                'cat_key' => $catKey,
                'type' => 'image'
            ];
        }

        // "All": property views, rooms, then every other tab in list order ("Other" last), videos at the end.
        $order = array_unique(array_merge(['property_views', 'rooms'], array_keys($tabLabels)));
        $galleryCategorized['all'] = array_merge(
            ...array_map(fn ($k) => $galleryCategorized[$k] ?? [], $order),
            ...[$galleryCategorized['videos']]
        );

        // Tabs after "Video", "Rooms" and "Property views", in list order, with their labels.
        $galleryCategorized['labels'] = $tabLabels;

        return $galleryCategorized;
    }
}
