<?php

declare(strict_types=1);

namespace App\Services\Trips;

use App\Models\SmsMessage;
use App\Models\TripBooking;
use App\Models\TripPost;

/**
 * Trip Board text messages. Plain English letters only: one Bangla letter or a taka sign makes
 * the gateway count 70 letters a message instead of 160. So no names or titles in here.
 */
class TripSms
{
    public static function confirmed(TripBooking $b): void
    {
        self::send($b->passenger_phone, "{$b->seats} seat(s) confirmed, " . self::when($b->trip) . ". Organizer {$b->trip->contact_phone}. Ticket: {$b->ticketUrl()}");
    }

    public static function requested(TripBooking $b, int $hours): void
    {
        self::send($b->trip->contact_phone, "{$b->seats} seat(s) asked on trip {$b->trip->code}. Accept within {$hours} hours: " . route('trip-board.mine', ['tab' => 'passengers']));
    }

    public static function paid(TripBooking $b): void
    {
        self::send($b->trip->contact_phone, "{$b->seats} seat(s) booked and paid on trip {$b->trip->code}, " . self::when($b->trip) . ". Passenger {$b->passenger_phone}.");
    }

    public static function cancelled(TripBooking $b, bool $toOrganizer = false): void
    {
        if ($toOrganizer) {
            self::send($b->trip->contact_phone, "booking {$b->reference} on trip {$b->trip->code} was cancelled by the passenger. {$b->seats} seat(s) are free again.");

            return;
        }
        $help = support_phone();
        self::send($b->passenger_phone, "your booking {$b->reference} for " . self::when($b->trip) . ' was cancelled.' . ($b->payment_status === 'refund_due' ? ' Your payment will be refunded.' : '') . ($help !== '' ? " Help: {$help}" : ''));
    }

    public static function moved(TripBooking $b): void
    {
        self::send($b->passenger_phone, "your trip {$b->trip->code} has changed. It leaves " . self::when($b->trip) . ". See: {$b->ticketUrl()}");
    }

    public static function refunded(TripBooking $b, float $amount): void
    {
        self::send($b->passenger_phone, 'BDT ' . number_format($amount) . " for booking {$b->reference} was sent back to you. It can take a few days to arrive.");
    }

    public static function reminder(TripBooking $b): void
    {
        $due = $b->payment_method === TripBooking::PAY_ORGANIZER ? ' Pay BDT ' . number_format($b->total_amount) . ' to the organizer.' : '';
        self::send($b->passenger_phone, 'reminder: your trip leaves ' . self::when($b->trip) . ".{$due} Organizer {$b->trip->contact_phone}. Ticket: {$b->ticketUrl()}");
    }

    public static function organizerReminder(TripPost $trip, int $seats): void
    {
        self::send($trip->contact_phone, "reminder: trip {$trip->code} leaves " . self::when($trip) . " with {$seats} seat(s). Check tickets: " . route('trip-board.checkin', $trip->id));
    }

    private static function when(TripPost $trip): string
    {
        return $trip->departs_at->timezone(site_tz())->format('d M h:i A');
    }

    /** A text message problem must never undo or hide a booking that was already saved. */
    private static function send(?string $phone, string $text): void
    {
        if (TripSettings::sms()) {
            rescue(fn () => SmsMessage::post($phone, 'Prime Booking: ' . $text));
        }
    }
}
