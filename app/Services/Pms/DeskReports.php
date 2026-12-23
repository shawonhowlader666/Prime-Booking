<?php

declare(strict_types=1);

namespace App\Services\Pms;

use App\Models\Booking;
use App\Models\PmsBooking;
use App\Models\PmsHotel;
use App\Services\Booking\BookingLifecycleService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** What the hotel's desk reports about a Prime Booking guest: arrived, left, did not come. */
class DeskReports
{
    public function __construct(private readonly BookingLifecycleService $lifecycle)
    {
    }

    /**
     * Safe to repeat.
     *
     * @throws \DomainException when the booking can no longer take this status
     */
    public function apply(PmsHotel $hotel, Booking $booking, int $unit, string $status, CarbonImmutable $at): void
    {
        DB::transaction(function () use ($hotel, $booking, $unit, $status, $at) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $row     = PmsBooking::where('booking_id', $booking->id)->where('pms_hotel_id', $hotel->id)->lockForUpdate()->first()
                ?? throw new \DomainException('This booking was not sent to the hotel.');

            if (in_array($status, ['checked_in', 'checked_out'], true)) {
                if (! in_array($booking->status, ['confirmed', 'completed'], true)) {
                    throw new \DomainException("The booking is {$booking->status} on Prime Booking.");
                }
                if (! $booking->checked_in_at) {
                    $booking->forceFill(['checked_in_at' => $at])->save();
                }
            }

            $units = [$unit => ['status' => $status, 'at' => $at->toIso8601String()]] + ($row->units ?? []);
            ksort($units);
            $row->update(['units' => $units]);

            // One guest of a group staying away does not end the booking of the others.
            $absent = collect($units)->where('status', 'no_show')->count();
            if ($absent >= max(1, (int) $booking->rooms_count) && $booking->status === 'confirmed') {
                $result = $this->lifecycle->markNoShow($booking);
                if (! $result['ok']) {
                    throw new \DomainException($result['message']);
                }
            }
        });
    }
}
