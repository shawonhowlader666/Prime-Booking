<?php

declare(strict_types=1);

namespace App\Services\Pms;

use App\Models\PmsAvailability;
use App\Models\PmsHotel;
use App\Models\Room;
use Illuminate\Support\Facades\DB;

/** Stores the room numbers a hotel's PMS sends. */
class AvailabilityInbox
{
    /**
     * @param int $version When the PMS read the numbers, in milliseconds. Older news is ignored.
     * @param list<array{room_id:int,total?:int,nights:array<string,int>}> $roomTypes the hotel's complete list
     * @return bool false when newer numbers were already stored
     */
    public function store(PmsHotel $hotel, int $version, array $roomTypes): bool
    {
        return DB::transaction(function () use ($hotel, $version, $roomTypes) {
            $hotel = PmsHotel::whereKey($hotel->id)->lockForUpdate()->firstOrFail();
            if ($version <= $hotel->availability_version) {
                return false;
            }

            $rooms  = Room::where('property_id', $hotel->property_id)->pluck('id')->all();
            $today  = site_today();
            $listed = [];

            foreach ($roomTypes as $type) {
                // A type without a single room was not set up in the PMS yet. Keep selling by the
                // number on Prime Booking instead of closing the hotel online.
                if (! in_array((int) $type['room_id'], $rooms, true) || ($type['total'] ?? 1) < 1) {
                    continue;
                }
                $listed[] = (int) $type['room_id'];
                $this->storeRoom((int) $type['room_id'], $type['nights'], $today);
            }

            PmsAvailability::whereIn('room_id', array_diff($rooms, $listed))->delete();
            PmsAvailability::whereIn('room_id', $listed)->where('date', '<', $today)->delete();
            $hotel->update(['availability_version' => $version, 'availability_received_at' => now()]);

            return true;
        });
    }

    /** Back to the numbers on Prime Booking alone. */
    public function clear(PmsHotel $hotel): void
    {
        PmsAvailability::whereIn('room_id', Room::where('property_id', $hotel->property_id)->select('id'))->delete();
        $hotel->update(['availability_received_at' => null]);
    }

    /** Most nights stay the same between two messages, so only the changed ones are written. */
    private function storeRoom(int $roomId, array $nights, string $today): void
    {
        $known = PmsAvailability::where('room_id', $roomId)->get()
            ->mapWithKeys(fn ($row) => [substr((string) $row->date, 0, 10) => $row->available_qty]);
        $rows = [];
        foreach ($nights as $date => $free) {
            if ($date >= $today && $known->get($date) !== (int) $free) {
                $rows[] = ['room_id' => $roomId, 'date' => $date, 'available_qty' => (int) $free];
            }
        }

        foreach (array_chunk($rows, 300) as $chunk) {
            PmsAvailability::upsert($chunk, ['room_id', 'date'], ['available_qty']);
        }
    }
}
