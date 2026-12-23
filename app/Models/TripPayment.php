<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One gateway payment on the Trip Board: seats, a boost, or commission an organizer owes. */
class TripPayment extends Model
{
    public const INITIATED  = 'initiated';
    public const PAID       = 'paid';
    public const FAILED     = 'failed';
    public const REVIEW     = 'review';     // the gateway confirmed a different amount
    public const REFUND_DUE = 'refund_due'; // money received that must go back
    public const REFUNDED   = 'refunded';

    protected $guarded = ['id'];

    protected $casts = [
        'amount'           => 'float',
        'gateway_response' => 'array',
        'paid_at'          => 'datetime',
        'refunded_at'      => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(TripPost::class, 'trip_post_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(TripBooking::class, 'trip_booking_id');
    }

    /** Has the gateway's money for this row already been dealt with? */
    public function isSettled(): bool
    {
        return ! in_array($this->status, [self::INITIATED, self::FAILED], true);
    }

    public function purposeLabel(): string
    {
        return match ($this->purpose) {
            'boost'      => 'Trip boost',
            'commission' => 'Commission due',
            default      => 'Trip seats',
        };
    }
}
