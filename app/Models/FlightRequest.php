<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A flight ticket request sent to the ticketing desk. It is not a ticket: the desk
 * confirms the real fare and seat with the airline. Its progress follows the linked
 * inquiry, which the admin answers in Admin → Inquiries.
 */
class FlightRequest extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'inquiry_id',
        'airline_name', 'flight_number', 'origin', 'destination', 'flight_date', 'departure_time',
        'passengers', 'passenger_name', 'passenger_phone', 'passenger_email', 'quoted_amount',
    ];

    protected $casts = [
        'flight_date'   => 'date',
        'passengers'    => 'integer',
        'quoted_amount' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    /** Where the request stands, from the ticketing desk's handling of the inquiry. */
    public function statusKey(): string
    {
        return match (strtolower((string) $this->inquiry?->status)) {
            'resolved', 'closed'        => 'resolved',
            'answered', 'responded'     => 'in_progress',
            'cancelled', 'rejected'     => 'cancelled',
            default                     => 'requested',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->statusKey()) {
            'resolved'    => 'Handled by ticketing desk',
            'in_progress' => 'Ticketing desk replied',
            'cancelled'   => 'Cancelled',
            default       => 'Request received - not a ticket',
        };
    }

    /** The shape the voucher page prints. */
    public function toVoucher(): array
    {
        return [
            'pnr'             => $this->reference,
            'airline_name'    => $this->airline_name,
            'flight_number'   => $this->flight_number,
            'origin'          => $this->origin,
            'destination'     => $this->destination,
            'flight_date'     => $this->flight_date?->format('Y-m-d'),
            'departure_time'  => $this->departure_time,
            'passenger_name'  => $this->passenger_name,
            'passenger_phone' => $this->passenger_phone,
            'passenger_email' => $this->passenger_email,
            'seat'            => 'Assigned at ticketing',
            'status'          => strtoupper($this->statusLabel()),
            'issued_at'       => $this->created_at?->format('Y-m-d H:i:s'),
            'amount'          => (float) ($this->quoted_amount ?? 0),
        ];
    }
}
