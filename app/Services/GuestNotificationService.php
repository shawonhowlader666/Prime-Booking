<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\Mail;

/** Emails a guest about their booking. Returns false when there is no address or sending failed. */
class GuestNotificationService
{
    public function sendBookingConfirmation(Reservation $reservation): bool
    {
        return $this->send($reservation, 'Booking confirmed', "Your booking {$reservation->reservation_code} is confirmed.\n"
            .'Check-in: '.$reservation->check_in_date->format('d M Y')."\nCheck-out: ".$reservation->check_out_date->format('d M Y')
            ."\nRoom: {$reservation->roomType?->name}\nTotal: ৳".number_format((float) $reservation->total_amount, 2)
            ."\nPaid: ৳".number_format((float) $reservation->paid_amount, 2));
    }

    public function sendCheckOutThankYou(Reservation $reservation): bool
    {
        return $this->send($reservation, 'Thank you for staying with us', "Thank you for your stay.\n"
            ."Booking: {$reservation->reservation_code}\nTotal: ৳".number_format((float) $reservation->total_amount, 2)
            ."\nPaid: ৳".number_format((float) $reservation->paid_amount, 2));
    }

    private function send(Reservation $reservation, string $subject, string $text): bool
    {
        $guest = $reservation->guest;
        if (! filter_var($guest?->email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $hotel = $reservation->hotel;
        $body = "Dear {$guest->full_name},\n\n{$text}\n\n{$hotel->name}\n{$hotel->phone}";

        return rescue(function () use ($guest, $hotel, $subject, $body) {
            Mail::raw($body, fn ($mail) => $mail->to($guest->email)->from(config('mail.from.address'), $hotel->name)->subject("{$subject} - {$hotel->name}"));

            return true;
        }, false);
    }
}
