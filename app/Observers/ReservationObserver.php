<?php

namespace App\Observers;

use App\Jobs\EmailGuest;
use App\Jobs\PushBookingStatus;
use App\Models\Reservation;
use App\Services\PrimeBooking\AvailabilitySync;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class ReservationObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly AvailabilitySync $sync) {}

    public function saved(Reservation $reservation): void
    {
        $changed = $reservation->wasRecentlyCreated
            || $reservation->wasChanged(['status', 'room_type_id', 'check_in_date', 'check_out_date']);

        // Prime Booking already counts its own bookings, but moving one to another room type matters.
        if ($changed && (! $reservation->ota_reference || $reservation->wasChanged('room_type_id'))) {
            $this->sync->queue($reservation->hotel_id);
        }

        if ($reservation->ota_reference && $reservation->wasChanged('status')
            && in_array($reservation->status, ['CHECKED_IN', 'CHECKED_OUT', 'NO_SHOW'], true)) {
            PushBookingStatus::dispatch($reservation->hotel_id, $reservation->id, $reservation->status);
        }

        // Prime Booking sends its own confirmation; the thank-you comes from the hotel for everyone.
        if (($reservation->wasRecentlyCreated && $reservation->status === 'CONFIRMED' && ! $reservation->ota_reference)
            || ($reservation->wasChanged('status') && $reservation->status === 'CHECKED_OUT')) {
            EmailGuest::dispatch($reservation->hotel_id, $reservation->id, $reservation->status);
        }
    }
}
