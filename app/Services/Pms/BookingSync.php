<?php

declare(strict_types=1);

namespace App\Services\Pms;

use App\Exceptions\PmsRefused;
use App\Exceptions\PmsUnreachable;
use App\Jobs\DeliverPmsBooking;
use App\Models\Booking;
use App\Models\PmsBooking;
use App\Models\PmsHotel;
use Illuminate\Support\Facades\Log;

/**
 * Keeps the hotel's PMS equal to the bookings on Prime Booking.
 *
 * Each change raises the booking's version. The whole booking is sent, not the change, so a
 * lost, repeated or late message can never leave the hotel with a wrong booking. Until the PMS
 * confirms the newest version the row stays "due" and pms:deliver sends it again.
 */
class BookingSync
{
    /** Changes the hotel has to know about. */
    private const WATCHED = [
        'status', 'payment_status', 'room_id', 'rooms_count', 'check_in', 'check_out', 'guests', 'no_show_at',
        'guest_name', 'guest_email', 'guest_phone', 'total_price', 'special_requests',
    ];

    private const PAID = ['paid', 'completed'];

    public function __construct(private readonly PmsClient $client)
    {
    }

    public function changed(Booking $booking): void
    {
        if ($booking->wasRecentlyCreated || $booking->wasChanged(self::WATCHED)) {
            $this->touch($booking);
        }
    }

    /** Mark the booking as changed and send it once the surrounding transaction is saved. */
    public function touch(Booking $booking, ?string $holdToken = null): void
    {
        $hotel = PmsHotel::forProperty((int) $booking->property_id);
        if (! $hotel) {
            return;
        }

        $state  = $booking->isAwaitingPayment() ? PmsBooking::WAITING : PmsBooking::DUE;
        $values = ['state' => $state, 'attempts' => 0, 'next_attempt_at' => null, 'last_error' => null]
            + ($holdToken ? ['hold_token' => $holdToken] : []);

        if (! PmsBooking::where('booking_id', $booking->id)->increment('version', 1, $values)) {
            // A finished or cancelled booking the hotel never heard of is of no use to it.
            if ($this->status($booking) !== 'confirmed' || $booking->check_out?->toDateString() < site_today()) {
                return;
            }
            PmsBooking::create($values + ['booking_id' => $booking->id, 'pms_hotel_id' => $hotel->id]);
        }

        if ($state === PmsBooking::DUE) {
            DeliverPmsBooking::dispatch((int) $booking->id)->afterCommit();
        }
    }

    /** Send every current and future booking, for a hotel that was just connected. */
    public function sendUpcoming(PmsHotel $hotel): void
    {
        Booking::where('property_id', $hotel->property_id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('check_out', '>=', site_today())
            ->whereNotIn('id', PmsBooking::select('booking_id'))
            ->eachById(fn (Booking $booking) => $this->touch($booking), 200);
    }

    /** Send the newest version. Never throws: a hotel's PMS must not be able to break a checkout. */
    public function deliver(int $bookingId): void
    {
        $row = PmsBooking::with('hotel')->where('booking_id', $bookingId)->first();
        if (! $row || $row->state !== PmsBooking::DUE || $row->hotel->state !== PmsHotel::OPEN || $row->hotel->rooms_pending) {
            return; // stays due; its room type may have to arrive first
        }

        $booking = Booking::find($bookingId);
        $mine    = fn () => PmsBooking::whereKey($row->id)->where('version', $row->version);

        if (! $booking?->room_id) {
            $mine()->update(['state' => PmsBooking::REFUSED, 'last_error' => 'The booking has no room type.']);

            return;
        }

        try {
            $answer = $this->client->send('PUT', "hotels/{$row->hotel->code}/bookings/" . rawurlencode($booking->booking_reference), $this->payload($booking, $row));
        } catch (PmsRefused $e) {
            $mine()->update(['state' => PmsBooking::REFUSED, 'last_error' => $e->getMessage()]);
            Log::error("The PMS refused booking {$booking->booking_reference}: {$e->getMessage()}");

            return;
        } catch (PmsUnreachable $e) {
            $mine()->update([
                'attempts'        => $row->attempts + 1,
                'next_attempt_at' => now()->addSeconds(min(3600, 60 * 2 ** min(6, $row->attempts))),
                'last_error'      => $e->getMessage(),
            ]);

            return;
        }

        $overbooked = collect($answer['reservations'] ?? [])->contains(fn ($r) => ! empty($r['overbooked']));
        PmsBooking::whereKey($row->id)->where('sent_version', '<', $row->version)
            ->update(['sent_version' => $row->version, 'sent_at' => now(), 'overbooked' => $overbooked]);
        // Changed again while this was on its way: the newer version stays due.
        $mine()->update(['state' => PmsBooking::SENT, 'attempts' => 0, 'next_attempt_at' => null, 'last_error' => null]);

        if ($overbooked) {
            Log::warning("Booking {$booking->booking_reference} is more than hotel {$row->hotel->code} has free.");
        }
    }

    private function payload(Booking $booking, PmsBooking $row): array
    {
        $status = $this->status($booking);
        $total  = round((float) ($booking->total_price ?? $booking->total_amount ?? 0), 2);
        $paid   = in_array($booking->payment_status, self::PAID, true) ? $total : ($booking->holdsDeposit() ? round((float) $booking->deposit_amount, 2) : 0.0);

        return [
            'version'          => $row->version,
            'status'           => $status,
            'room_id'          => (int) $booking->room_id,
            'units'            => max(1, (int) $booking->rooms_count),
            'check_in'         => $booking->check_in->toDateString(),
            'check_out'        => $booking->check_out->toDateString(),
            'adults'           => max(1, (int) $booking->guests),
            'children'         => 0,
            'guest'            => [
                'name'  => trim((string) $booking->guest_name) ?: 'Guest',
                'email' => $booking->guest_email ?: null,
                'phone' => $booking->guest_phone ? mb_substr($booking->guest_phone, 0, 30) : null,
            ],
            'total'            => $total,
            'paid'             => $paid,
            // Money kept after a cancellation or no-show is what the guest was charged for it.
            'fee'              => $status === 'confirmed' ? 0 : $paid,
            'special_requests' => $booking->special_requests ? mb_substr($booking->special_requests, 0, 5000) : null,
            'hold_token'       => $row->hold_token,
        ];
    }

    private function status(Booking $booking): string
    {
        return match (true) {
            $booking->no_show_at !== null                                          => 'no_show',
            in_array($booking->status, ['pending', 'confirmed', 'completed'], true) => 'confirmed',
            default                                                                => 'cancelled',
        };
    }
}
