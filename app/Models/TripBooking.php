<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Seats a member booked on a trip. */
class TripBooking extends Model
{
    public const AWAITING_PAYMENT = 'awaiting_payment'; // online: seats held until hold_expires_at
    public const REQUESTED        = 'requested';        // pay the organizer: waits for the organizer's yes
    public const CONFIRMED        = 'confirmed';
    public const COMPLETED        = 'completed';
    public const CANCELLED        = 'cancelled';
    public const EXPIRED          = 'expired';

    /** Statuses that occupy seats. */
    public const HOLDS_SEATS = [self::AWAITING_PAYMENT, self::REQUESTED, self::CONFIRMED, self::COMPLETED];

    public const ONLINE        = 'online';
    public const PAY_ORGANIZER = 'pay_organizer';

    protected $guarded = ['id'];

    protected $casts = [
        'seats'                    => 'integer',
        'price_per_seat'           => 'float',
        'discount_amount'          => 'float',
        'platform_discount_amount' => 'float',
        'total_amount'             => 'float',
        'commission_rate'          => 'float',
        'commission_amount'        => 'float',
        'organizer_amount'         => 'float',
        'hold_expires_at'          => 'datetime',
        'confirmed_at'             => 'datetime',
        'checked_in_at'            => 'datetime',
        'reminded_at'              => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(fn (self $booking) => $booking->ticket_code ??= \Illuminate\Support\Str::random(14));
    }

    /** Whoever holds this link holds the ticket. */
    public function ticketUrl(): string
    {
        return route('trip-board.ticket', $this->ticket_code);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(TripPost::class, 'trip_post_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id')->withTrashed();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TripPayment::class);
    }

    public function review(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TripReview::class);
    }

    public function isConfirmed(): bool
    {
        return in_array($this->status, [self::CONFIRMED, self::COMPLETED], true);
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, [self::AWAITING_PAYMENT, self::REQUESTED, self::CONFIRMED], true) && ! $this->trip->hasDeparted();
    }
}
