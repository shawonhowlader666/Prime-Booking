<?php

declare(strict_types=1);

namespace App\Services\Pms;

use App\Exceptions\PmsRefused;
use App\Exceptions\PmsUnreachable;
use App\Models\PmsHotel;
use App\Models\Room;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Asks the hotel's PMS to keep the rooms aside just before a booking is made, so the desk and
 * the website cannot both sell the last room.
 *
 * When the PMS does not answer, the sale goes on with the numbers it last sent: a hotel's
 * internet must not stop its bookings. If that ever sells too many, the booking is flagged.
 */
class RoomGuard
{
    private const PAUSED = 'pms_hold_paused';

    public function __construct(private readonly PmsClient $client)
    {
    }

    /**
     * @return string|null the hold's token, or null when no hold was needed or possible
     *
     * @throws \DomainException when the hotel has no room left
     */
    public function hold(Room $room, string $checkIn, string $checkOut, int $units): ?string
    {
        $hotel = PmsHotel::forProperty((int) $room->property_id);
        // Also asked before the hotel's first room numbers arrive: the desk may already be selling.
        if (! $hotel || $hotel->rooms_pending || Cache::has(self::PAUSED)) {
            return null;
        }

        $token = 'pb-' . Str::random(40);

        try {
            $this->client->send('POST', "hotels/{$hotel->code}/holds", [
                'token' => $token, 'room_id' => (int) $room->id, 'check_in' => $checkIn, 'check_out' => $checkOut, 'units' => $units,
            ], (float) config('pms.hold_timeout_seconds'));
        } catch (PmsRefused $e) {
            if ($e->reason === 'sold_out') {
                throw new \DomainException('Sorry! The last room was just taken for these dates. Please select another date or room.');
            }
            if ($e->reason === 'not_set_up') {
                return null; // the desk does not sell this type yet
            }
            Log::error("The PMS refused a hold for hotel {$hotel->code}: {$e->getMessage()}");

            return null;
        } catch (PmsUnreachable $e) {
            Cache::put(self::PAUSED, 1, (int) config('pms.hold_pause_seconds'));
            Log::warning("No hold from hotel {$hotel->code}: {$e->getMessage()}");

            return null;
        }

        return $token;
    }

    /** The booking was not made after all. An unreleased hold also ends by itself. */
    public function release(?Room $room, ?string $token): void
    {
        $hotel = $room && $token ? PmsHotel::forProperty((int) $room->property_id) : null;
        if (! $hotel) {
            return;
        }

        try {
            $this->client->send('DELETE', "hotels/{$hotel->code}/holds/{$token}", [], (float) config('pms.hold_timeout_seconds'));
        } catch (PmsRefused | PmsUnreachable) {
            // It expires in the PMS within the payment window.
        }
    }
}
