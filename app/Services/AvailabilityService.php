<?php

namespace App\Services;

use App\Exceptions\NoRoomAvailable;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomHold;
use App\Models\RoomType;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * How many rooms of a type are free on each night.
 *
 * free = rooms that can be sold - bookings that cover the night - unexpired holds
 *
 * Always read from the database. Anything that sells a room must call lockType() first,
 * inside a transaction, so two sales of the last room cannot both succeed.
 */
class AvailabilityService
{
    public const NOT_SELLABLE = ['MAINTENANCE', 'OUT_OF_ORDER'];

    /** Serialise sales of one room type until the surrounding transaction ends. */
    public function lockType(int $hotelId, int $roomTypeId): RoomType
    {
        return RoomType::where('hotel_id', $hotelId)->whereKey($roomTypeId)->lockForUpdate()->firstOrFail();
    }

    /**
     * Free rooms per night for [from, to).
     *
     * @param  bool  $forPrimeBooking  Leave out Prime Booking's own bookings and holds: it subtracts those itself.
     * @return array<string, int> Y-m-d => free rooms (never below zero)
     */
    public function freeByNight(
        RoomType $type,
        string $from,
        string $to,
        ?int $ignoreReservationId = null,
        ?string $ignoreHoldToken = null,
        bool $forPrimeBooking = false,
    ): array {
        $capacity = $this->sellableRooms($type)->count();
        $today = CarbonImmutable::today()->toDateString();

        $stays = $this->overlapping(Reservation::where('hotel_id', $type->hotel_id)->where('room_type_id', $type->id), $from, $to)
            ->when($ignoreReservationId, fn ($q) => $q->whereKeyNot($ignoreReservationId))
            ->when($forPrimeBooking, fn ($q) => $q->whereNull('ota_reference'))
            ->get(['id', 'status', 'check_in_date', 'check_out_date'])
            ->map(fn (Reservation $r) => [$r->check_in_date->toDateString(), $this->occupiedUntil($r, $today), 1]);

        $holds = $forPrimeBooking ? collect() : RoomHold::where('hotel_id', $type->hotel_id)
            ->where('room_type_id', $type->id)
            ->where('expires_at', '>', now())
            ->where('check_in_date', '<', $to)
            ->where('check_out_date', '>', $from)
            ->when($ignoreHoldToken, fn ($q) => $q->where('token', '!=', $ignoreHoldToken))
            ->get()
            ->map(fn (RoomHold $h) => [$h->check_in_date->toDateString(), $h->check_out_date->toDateString(), $h->units]);

        $taken = $stays->concat($holds);
        $free = [];
        foreach (CarbonPeriod::create($from, CarbonImmutable::parse($to)->subDay()) as $day) {
            $night = $day->toDateString();
            $used = $taken->sum(fn (array $t) => $t[0] <= $night && $t[1] > $night ? $t[2] : 0);
            $free[$night] = max(0, $capacity - $used);
        }

        return $free;
    }

    /** @throws NoRoomAvailable when any night has fewer than $units free rooms */
    public function assertFree(RoomType $type, string $from, string $to, int $units = 1, ?int $ignoreReservationId = null, ?string $ignoreHoldToken = null): void
    {
        foreach ($this->freeByNight($type, $from, $to, $ignoreReservationId, $ignoreHoldToken) as $night => $free) {
            if ($free < $units) {
                $date = CarbonImmutable::parse($night)->format('d M Y');
                throw new NoRoomAvailable($free === 0
                    ? "{$type->name} is fully booked on {$date}."
                    : "Only {$free} {$type->name} room(s) are left on {$date}.");
            }
        }
    }

    /** Is this exact room free for every night of [from, to)? */
    public function roomIsFree(Room $room, string $from, string $to, ?int $ignoreReservationId = null): bool
    {
        return ! $this->overlapping(Reservation::where('hotel_id', $room->hotel_id)->where('room_id', $room->id), $from, $to)
            ->when($ignoreReservationId, fn ($q) => $q->whereKeyNot($ignoreReservationId))
            ->exists();
    }

    /** Rooms of the type that are free for the whole stay, ready rooms first. */
    public function freeRooms(RoomType $type, string $from, string $to, ?int $ignoreReservationId = null): Collection
    {
        $busy = $this->overlapping(Reservation::where('hotel_id', $type->hotel_id)->whereNotNull('room_id'), $from, $to)
            ->when($ignoreReservationId, fn ($q) => $q->whereKeyNot($ignoreReservationId))
            ->pluck('room_id');

        return $this->sellableRooms($type)->whereNotIn('id', $busy)->orderBy('room_number')->get()
            ->sortBy(fn (Room $room) => $room->status === 'AVAILABLE' ? 0 : 1)
            ->values();
    }

    private function sellableRooms(RoomType $type): Builder
    {
        return Room::where('hotel_id', $type->hotel_id)
            ->where('room_type_id', $type->id)
            ->where('is_active', true)
            ->whereNotIn('status', self::NOT_SELLABLE);
    }

    /** A guest who should have left before today but has not still occupies the room tonight. */
    private function occupiedUntil(Reservation $reservation, string $today): string
    {
        $out = $reservation->check_out_date->toDateString();

        return $reservation->status === 'CHECKED_IN' && $out < $today
            ? CarbonImmutable::parse($today)->addDay()->toDateString()
            : $out;
    }

    private function overlapping(Builder $query, string $from, string $to): Builder
    {
        $today = CarbonImmutable::today()->toDateString();

        return $query->whereIn('status', Reservation::HOLDS_ROOM)
            ->where('check_in_date', '<', $to)
            ->where(fn ($q) => $q->where('check_out_date', '>', $from)
                ->when($from <= $today, fn ($q) => $q->orWhere(
                    fn ($q) => $q->where('status', 'CHECKED_IN')->where('check_out_date', '<', $today)
                )));
    }
}
