<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PmsBooking;
use App\Models\PmsHotel;
use App\Services\Pms\BookingSync;
use App\Services\Pms\HotelAccounts;
use App\Services\Pms\PmsClient;
use Illuminate\Console\Command;

/** Sends what the PMS has not confirmed yet, and any booking that was missed. */
class DeliverToPms extends Command
{
    protected $signature = 'pms:deliver {--seconds=45 : Stop after this time}';

    protected $description = 'Send waiting room types and bookings to the hotels\' PMS';

    public function handle(PmsClient $client, HotelAccounts $accounts, BookingSync $bookings): int
    {
        if (! $client->isConfigured()) {
            return self::SUCCESS;
        }

        $until = now()->addSeconds((int) $this->option('seconds'));

        foreach (PmsHotel::open()->whereNotNull('property_id')->get() as $hotel) {
            $hotel->rooms_pending ? $accounts->sendRooms($hotel) : $bookings->sendUpcoming($hotel);
        }

        // The queue sends a fresh change within seconds; this picks up what it could not.
        PmsBooking::where('state', PmsBooking::DUE)
            ->where('updated_at', '<=', now()->subMinute())
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->whereIn('pms_hotel_id', PmsHotel::open()->select('id'))
            ->orderBy('id')->limit(500)->pluck('booking_id')
            ->each(function ($bookingId) use ($bookings, $until) {
                $bookings->deliver((int) $bookingId);

                return now()->lt($until);
            });

        return self::SUCCESS;
    }
}
