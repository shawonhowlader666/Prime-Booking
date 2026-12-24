<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Trips\TripSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A boat trip a member put on the Trip Board.
 *
 * "Sold out" is not a status: it follows from the seats, so a cancelled booking
 * puts the trip back on the board by itself.
 */
class TripPost extends Model
{
    public const PENDING   = 'pending';
    public const APPROVED  = 'approved';
    public const REJECTED  = 'rejected';
    public const HIDDEN    = 'hidden';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';
    public const EXPIRED   = 'expired'; // departure passed before it was ever approved

    public const TYPES = [
        'nouka'     => ['label' => 'Nouka (country boat)', 'icon' => 'fa-sailboat'],
        'trawler'   => ['label' => 'Trawler', 'icon' => 'fa-fish'],
        'speedboat' => ['label' => 'Speedboat', 'icon' => 'fa-gauge-high'],
        'houseboat' => ['label' => 'Houseboat', 'icon' => 'fa-house'],
        'launch'    => ['label' => 'Launch', 'icon' => 'fa-ferry'],
        'ship'      => ['label' => 'Ship', 'icon' => 'fa-ship'],
        'other'     => ['label' => 'Other boat', 'icon' => 'fa-anchor'],
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'departs_at'                => 'datetime',
        'returns_at'                => 'datetime',
        'boosted_until'             => 'datetime',
        'approved_at'               => 'datetime',
        'inclusions'                => 'array',
        'hidden_by_admin'           => 'boolean',
        'is_demo'                   => 'boolean',
        'reminded_at'               => 'datetime',
        'seats_total'               => 'integer',
        'seats_booked'              => 'integer',
        'price_per_seat'            => 'float',
        'discount_percent'          => 'float',
        'platform_discount_percent' => 'float',
        'commission_rate'           => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $trip) {
            $trip->code ??= 'TRP-' . Str::upper(Str::random(7));
            $trip->slug ??= (Str::slug($trip->title) ?: 'trip') . '-' . Str::lower(Str::random(6));
        });
        // A new departure time needs a new reminder.
        static::updating(function (self $trip) {
            if ($trip->isDirty('departs_at')) {
                $trip->reminded_at = null;
                $trip->bookings()->update(['reminded_at' => null]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(TripOrganizer::class, 'user_id', 'user_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(TripMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(TripBooking::class);
    }

    /** On the public board: approved, not departed, seats left, organizer in good standing. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::APPROVED)
            ->where('departs_at', '>', now())
            ->whereColumn('seats_booked', '<', 'seats_total')
            ->whereDoesntHave('organizer', fn ($q) => $q->where('is_blocked', true))
            ->whereHas('user', fn ($q) => $q->where('status', '!=', 'banned')
                ->where(fn ($s) => $s->whereNull('suspended_until')->orWhere('suspended_until', '<=', now())));
    }

    /** Admin pins first, then paid boosts, then the order the admin chose for the rest; demo trips after real ones. */
    public function scopeBoardOrder(Builder $query): Builder
    {
        $query->orderByDesc('admin_priority')
            ->orderByRaw('CASE WHEN boosted_until > ? THEN 0 ELSE 1 END', [now()->toDateTimeString()])
            ->orderBy('is_demo');

        match (TripSettings::order()) {
            'departure' => $query->orderBy('departs_at'),
            'price'     => $query->orderByRaw('price_per_seat * (100 - discount_percent)'),
            default     => $query->orderByDesc('approved_at'),
        };

        return $query->orderByDesc('id');
    }

    public function seatsLeft(): int
    {
        return max(0, $this->seats_total - $this->seats_booked);
    }

    public function isSoldOut(): bool
    {
        return $this->seatsLeft() === 0;
    }

    public function isBoosted(): bool
    {
        return $this->boosted_until !== null && $this->boosted_until->isFuture();
    }

    public function hasDeparted(): bool
    {
        return $this->departs_at->isPast();
    }

    /** Can a seat be booked right now (seat count aside)? Never on a demo trip: nobody would travel. */
    public function acceptsBookings(): bool
    {
        return ! $this->is_demo && $this->status === self::APPROVED && ! $this->hasDeparted() && ! $this->organizer?->is_blocked;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::PENDING, self::APPROVED, self::REJECTED, self::HIDDEN], true) && ! $this->hasDeparted();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type]['label'] ?? 'Other boat';
    }

    public function typeIcon(): string
    {
        return self::TYPES[$this->type]['icon'] ?? 'fa-anchor';
    }

    public function bannerUrl(): ?string
    {
        $path = $this->banner ?: $this->media->firstWhere('kind', 'image')?->path;

        return $path ? media_url($path) : null;
    }

    /** Embed address for a YouTube link, or null. */
    public function videoEmbedUrl(): ?string
    {
        return self::youtubeId($this->video_url) ? 'https://www.youtube-nocookie.com/embed/' . self::youtubeId($this->video_url) : null;
    }

    public static function youtubeId(?string $url): ?string
    {
        return preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})~', (string) $url, $m) ? $m[1] : null;
    }

    /** A phone number, link or e-mail in the public text lets people book around the platform. */
    public function mentionsContact(): bool
    {
        $text = strtr($this->title . ' ' . $this->description . ' ' . $this->meeting_point . ' ' . implode(' ', $this->inclusions ?? []), array_combine(
            ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9)
        ));

        return (bool) preg_match('/(?:\+?88)?0\s*1(?:[\s\-.]*\d){9}|https?:\/\/|www\.|[\w.]+@[\w.]+\.\w+|wa\.me|t\.me/i', $text);
    }
}
