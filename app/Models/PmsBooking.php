<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How far one booking has travelled to the hotel's PMS. See App\Services\Pms\BookingSync. */
class PmsBooking extends Model
{
    public const WAITING = 'waiting';
    public const DUE     = 'due';
    public const SENT    = 'sent';
    public const REFUSED = 'refused';

    protected $fillable = [
        'booking_id', 'pms_hotel_id', 'state', 'version', 'sent_version', 'hold_token', 'attempts',
        'next_attempt_at', 'sent_at', 'last_error', 'units', 'overbooked',
    ];

    protected $casts = [
        'version'         => 'integer',
        'sent_version'    => 'integer',
        'attempts'        => 'integer',
        'next_attempt_at' => 'datetime',
        'sent_at'         => 'datetime',
        'units'           => 'array',
        'overbooked'      => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(PmsHotel::class, 'pms_hotel_id');
    }
}
