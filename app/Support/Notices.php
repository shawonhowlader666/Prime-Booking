<?php

namespace App\Support;

use App\Models\EmployeeLeave;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\FrontDeskService;

/** What waits for this person right now, for the bell in the top bar. Counted live, nothing is stored. */
class Notices
{
    /** @return list<array{title: string, text: string, url: string, tone: string}> */
    public static function for(User $user): array
    {
        $hotel = $user->hotel;
        $desk = app(FrontDeskService::class);
        $list = [];
        $add = function (int $count, string $title, string $text, string $url, string $tone) use (&$list) {
            if ($count > 0) {
                $list[] = ['title' => __($title), 'text' => __($text, ['count' => $count]), 'url' => $url, 'tone' => $tone];
            }
        };

        if ($user->can('reservations.view')) {
            $front = $hotel->hasMenu('desk') ? route('desk') : route('reservations');
            $add(Reservation::where('status', 'CONFIRMED')->where('is_overbooked', true)->count(), 'No free room', ':count online bookings need a room', route('reservations'), 'danger');
            $add(Reservation::where('source', 'PRIME_BOOKING_OTA')->where('created_at', '>=', today())->count(), 'New online bookings', ':count booked online today', route('reservations', ['source' => 'PRIME_BOOKING_OTA']), 'primary');
            $add($desk->arrivals($hotel->id)->count(), 'Arriving', ':count guests are expected', $front, 'success');
            $add($desk->departures($hotel->id)->count(), 'Leaving', ':count guests should check out', $front, 'warning');
        }
        if ($user->can('housekeeping.view') && $hotel->hasMenu('cleaning')) {
            $add(Room::where('is_active', true)->whereIn('status', ['DIRTY', 'CLEANING'])->count(), 'House keeping', ':count rooms to clean', route('housekeeping.cleaning'), 'info');
        }
        if ($user->can('hrms.manage') && $hotel->hasMenu('leave')) {
            $add(EmployeeLeave::where('status', 'PENDING')->count(), 'Leave', ':count leave requests wait for an answer', route('hrms.leaves'), 'primary');
        }

        return $list;
    }
}
