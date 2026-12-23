<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\PmsHotel;
use App\Models\Room;
use App\Services\Pms\HotelAccounts;

/** Keeps the room types in a hotel's PMS equal to its rooms on Prime Booking. */
class PmsRoomObserver
{
    public function saved(Room $room): void
    {
        if ($room->wasRecentlyCreated || $room->wasChanged(['name', 'max_adults', 'max_children', 'max_guests'])) {
            $this->send($room);
        }
    }

    public function deleted(Room $room): void
    {
        $this->send($room);
    }

    private function send(Room $room): void
    {
        if ($hotel = PmsHotel::forProperty((int) $room->property_id)) {
            app(HotelAccounts::class)->roomsChanged($hotel);
        }
    }
}
