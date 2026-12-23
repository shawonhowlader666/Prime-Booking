<?php

namespace App\Jobs;

use App\Models\Reservation;
use App\Services\GuestNotificationService;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Emails the guest after a booking at the desk and after check-out, without keeping reception waiting. */
class EmailGuest implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $hotelId, public int $reservationId, public string $status) {}

    public function handle(GuestNotificationService $mail, TenantContext $tenant): void
    {
        $tenant->runFor($this->hotelId, function () use ($mail) {
            $reservation = Reservation::with(['guest', 'hotel', 'roomType', 'folio'])->find($this->reservationId);

            // Cancelled or changed again before the queue got here.
            if ($reservation?->status !== $this->status) {
                return;
            }

            $this->status === 'CHECKED_OUT'
                ? $mail->sendCheckOutThankYou($reservation)
                : $mail->sendBookingConfirmation($reservation);
        });
    }
}
