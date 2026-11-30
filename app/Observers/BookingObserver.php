<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Booking;
use App\Notifications\PaymentReceipt;
use App\Notifications\VendorNewBooking;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * E-mails that follow a booking's life: the vendor hears about every new booking, the guest gets
 * a receipt when the payment is recorded as paid (by the gateway or by an admin/vendor).
 * A failing mail server never breaks the booking itself.
 */
class BookingObserver
{
    public function created(Booking $booking): void
    {
        $this->safely('vendor new-booking', $booking, function () use ($booking) {
            $vendor = $booking->property?->vendor;
            if ($vendor && filter_var($vendor->email, FILTER_VALIDATE_EMAIL)) {
                $vendor->notify(new VendorNewBooking($booking));
            }
        });
    }

    public function updated(Booking $booking): void
    {
        if ($booking->wasChanged('payment_status') && $booking->payment_status === 'paid') {
            $this->safely('payment receipt', $booking, function () use ($booking) {
                if (filter_var($booking->guest_email, FILTER_VALIDATE_EMAIL)) {
                    Notification::route('mail', $booking->guest_email)->notify(new PaymentReceipt($booking));
                }
            });
        }
    }

    private function safely(string $what, Booking $booking, callable $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            Log::warning("{$what} e-mail failed for booking {$booking->booking_reference}: " . $e->getMessage());
        }
    }
}
