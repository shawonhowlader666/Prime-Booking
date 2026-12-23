<?php

namespace App\Services\PrimeBooking;

use App\Jobs\PushAvailability;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;

/**
 * Tells Prime Booking how many rooms it may sell on each night.
 *
 * The number leaves out Prime Booking's own bookings, because Prime Booking subtracts those
 * itself. Sending the plain free count would subtract them twice.
 */
class AvailabilitySync
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly Client $client,
    ) {}

    public function isLinked(?Hotel $hotel): bool
    {
        return $hotel !== null && filled($hotel->prime_booking_property_id) && ! $hotel->archived_at && $this->client->isConfigured();
    }

    public function queue(int $hotelId): void
    {
        if ($this->isLinked(Hotel::find($hotelId))) {
            PushAvailability::dispatch($hotelId)->afterCommit();
        }
    }

    public function payload(Hotel $hotel): array
    {
        $from = CarbonImmutable::today();
        $to = $from->addDays(config('pms.prime_booking.horizon_days'));

        return [
            'hotel_code' => $hotel->code,
            'generated_at' => now()->getTimestampMs(),
            'room_types' => RoomType::where('hotel_id', $hotel->id)->whereNotNull('prime_booking_room_id')->get()
                ->map(fn (RoomType $type) => [
                    'room_id' => $type->prime_booking_room_id,
                    // Zero tells Prime Booking that this type is not set up here yet, not that it is sold out.
                    'total' => $type->rooms()->where('is_active', true)->count(),
                    'nights' => $this->availability->freeByNight($type, $from->toDateString(), $to->toDateString(), forPrimeBooking: true),
                ])->values()->all(),
        ];
    }
}
