<?php

namespace App\Services;

use App\Models\Folio;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use Carbon\CarbonImmutable;

/** Numbers and boards the front desk looks at. Everything is read live from the bookings. */
class FrontDeskService
{
    /** @return array<string, int|float> */
    public function today(int $hotelId): array
    {
        $today = CarbonImmutable::today();
        $rooms = Room::where('hotel_id', $hotelId)->where('is_active', true)
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $total = (int) $rooms->sum();
        $occupied = (int) ($rooms['OCCUPIED'] ?? 0);
        $paid = fn (CarbonImmutable $from, CarbonImmutable $to) => (float) Payment::where('hotel_id', $hotelId)
            ->where('status', 'SUCCESS')->where('created_at', '>=', $from)->where('created_at', '<', $to)->sum('amount');

        return [
            'total_rooms' => $total,
            'occupied_rooms' => $occupied,
            'available_rooms' => (int) ($rooms['AVAILABLE'] ?? 0),
            'dirty_rooms' => (int) ($rooms['DIRTY'] ?? 0) + (int) ($rooms['CLEANING'] ?? 0),
            'maintenance_rooms' => (int) ($rooms['MAINTENANCE'] ?? 0) + (int) ($rooms['OUT_OF_ORDER'] ?? 0),
            'occupancy_rate' => $total > 0 ? round($occupied / $total * 100, 1) : 0.0,
            'today_check_ins' => $this->arrivals($hotelId)->count(),
            'today_check_outs' => $this->departures($hotelId)->count(),
            'in_house' => Reservation::where('hotel_id', $hotelId)->where('status', 'CHECKED_IN')->count(),
            'overbooked' => Reservation::where('hotel_id', $hotelId)->where('status', 'CONFIRMED')->where('is_overbooked', true)->count(),
            'today_revenue' => $paid($today, $today->addDay()),
            'month_revenue' => $paid($today->startOfMonth(), $today->startOfMonth()->addMonth()),
            'yesterday_revenue' => $paid($today->subDay(), $today),
            'last_month_revenue' => $paid($last = $today->startOfMonth()->subMonth(), min($last->addDays($today->day), $today->startOfMonth())),
            'today_bookings' => Reservation::where('hotel_id', $hotelId)->where('created_at', '>=', $today)->count(),
            'yesterday_bookings' => Reservation::where('hotel_id', $hotelId)->whereBetween('created_at', [$today->subDay(), $today->subSecond()])->count(),
            'unpaid' => (float) Folio::where('hotel_id', $hotelId)->where('status', 'OPEN')->where('balance', '>', 0)
                ->whereHas('reservation', fn ($q) => $q->whereIn('status', ['CHECKED_IN', 'CHECKED_OUT']))->sum('balance'),
        ];
    }

    /** Bookings due to arrive today or earlier that have not checked in. */
    public function arrivals(int $hotelId): \Illuminate\Database\Eloquent\Builder
    {
        return Reservation::where('hotel_id', $hotelId)->where('status', 'CONFIRMED')
            ->where('check_in_date', '<=', today()->toDateString());
    }

    /** Guests in the house who should leave today or should have left. */
    public function departures(int $hotelId): \Illuminate\Database\Eloquent\Builder
    {
        return Reservation::where('hotel_id', $hotelId)->where('status', 'CHECKED_IN')
            ->where('check_out_date', '<=', today()->toDateString());
    }

    /** @return list<array{date: string, label: string, amount: float}> payments received per day */
    public function revenueByDay(int $hotelId, int $days = 14): array
    {
        $from = CarbonImmutable::today()->subDays($days - 1);
        $byDay = Payment::where('hotel_id', $hotelId)->where('status', 'SUCCESS')->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, SUM(amount) as total')->groupBy('day')->pluck('total', 'day');

        return array_map(function (int $i) use ($from, $byDay) {
            $date = $from->addDays($i);

            return ['date' => $date->toDateString(), 'label' => $date->format('d M'), 'amount' => (float) ($byDay[$date->toDateString()] ?? 0)];
        }, range(0, $days - 1));
    }

    /** @return list<int> new bookings per day, oldest first; the same days as revenueByDay */
    public function bookingsByDay(int $hotelId, int $days = 14): array
    {
        $from = CarbonImmutable::today()->subDays($days - 1);
        $byDay = Reservation::where('hotel_id', $hotelId)->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupBy('day')->pluck('total', 'day');

        return array_map(fn (int $i) => (int) ($byDay[$from->addDays($i)->toDateString()] ?? 0), range(0, $days - 1));
    }

    /**
     * Room by night board. The day of check-out is free for the next guest.
     *
     * @return array{dates: list<string>, rows: list<array>, unassigned: \Illuminate\Support\Collection, daily: array<string, int>, total_rooms: int}
     */
    public function board(int $hotelId, ?string $start = null, int $days = 14, ?int $roomTypeId = null): array
    {
        $from = $start ? CarbonImmutable::parse($start)->startOfDay() : CarbonImmutable::today();
        $days = min(max($days, 1), 60);
        $to = $from->addDays($days);
        $dates = array_map(fn (int $i) => $from->addDays($i)->toDateString(), range(0, $days - 1));

        $rooms = Room::with('roomType:id,name')->where('hotel_id', $hotelId)->where('is_active', true)
            ->when($roomTypeId, fn ($q) => $q->where('room_type_id', $roomTypeId))->orderBy('room_number')->get();
        $bookings = Reservation::with(['guest:id,first_name,last_name', 'roomType:id,name'])->where('hotel_id', $hotelId)
            ->whereIn('status', Reservation::HOLDS_ROOM)
            ->when($roomTypeId, fn ($q) => $q->where('room_type_id', $roomTypeId))
            ->where('check_in_date', '<', $to->toDateString())->where('check_out_date', '>', $from->toDateString())
            ->orderBy('check_in_date')->get();

        $daily = array_fill_keys($dates, 0);
        $slots = [];
        foreach ($bookings as $booking) {
            $first = $booking->check_in_date->toDateString();
            foreach ($booking->nights() as $night) {
                if (isset($daily[$night])) {
                    $daily[$night]++;
                    if ($booking->room_id) {
                        $slots[$booking->room_id][$night] = ['booking' => $booking, 'first' => $night === $first || $night === $dates[0]];
                    }
                }
            }
        }

        return [
            'dates' => $dates,
            'rows' => $rooms->map(fn (Room $room) => ['room' => $room, 'nights' => $slots[$room->id] ?? []])->all(),
            'unassigned' => $bookings->whereNull('room_id')->values(),
            'daily' => $daily,
            'total_rooms' => $rooms->count(),
        ];
    }
}
