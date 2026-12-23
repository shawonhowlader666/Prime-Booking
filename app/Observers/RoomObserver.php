<?php

namespace App\Observers;

use App\Models\Room;
use App\Services\AvailabilityService;
use App\Services\PrimeBooking\AvailabilitySync;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class RoomObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly AvailabilitySync $sync) {}

    public function saved(Room $room): void
    {
        $outOfService = in_array($room->status, AvailabilityService::NOT_SELLABLE, true)
            || in_array($room->getPrevious()['status'] ?? null, AvailabilityService::NOT_SELLABLE, true);

        if ($room->wasRecentlyCreated || $room->wasChanged(['is_active', 'room_type_id']) || ($room->wasChanged('status') && $outOfService)) {
            $this->sync->queue($room->hotel_id);
        }
    }

    public function deleted(Room $room): void
    {
        $this->sync->queue($room->hotel_id);
    }
}
