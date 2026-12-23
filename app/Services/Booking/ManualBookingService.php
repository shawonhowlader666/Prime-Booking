<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\InventoryService;
use App\Services\Pms\BookingSync;
use App\Services\Pms\RoomGuard;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * A reservation entered by staff for a guest at the front desk or on the phone.
 *
 * It is priced by the same calculator as the website, takes inventory under the same
 * room lock, and is settled at the property (cash), so it never waits for a gateway.
 */
class ManualBookingService
{
    public function __construct(
        private readonly BookingPriceCalculator $calculator,
        private readonly InventoryService $inventory,
        private readonly BookingLifecycleService $lifecycle,
        private readonly RoomGuard $guard,
        private readonly BookingSync $pms,
    ) {
    }

    /**
     * Price of the stay, or the reason it cannot be sold.
     *
     * @return array{ok:bool,message:?string,quote:?array}
     */
    public function quote(Property $property, Room $room, string $checkIn, string $checkOut, int $rooms, int $guests): array
    {
        if ((int) $room->property_id !== (int) $property->id) {
            return ['ok' => false, 'message' => 'That room does not belong to this property.', 'quote' => null];
        }

        $rooms = max(1, $rooms);
        if ($rooms > BookingPriceCalculator::MAX_ROOMS_PER_BOOKING) {
            return ['ok' => false, 'message' => 'One reservation can hold at most ' . BookingPriceCalculator::MAX_ROOMS_PER_BOOKING . ' rooms.', 'quote' => null];
        }

        $perRoom = (int) ($room->max_guests ?? 0);
        if ($perRoom > 0) {
            $limit = ($perRoom + (int) ($room->max_children ?? 0)) * $rooms;
            if ($guests > $limit) {
                return ['ok' => false, 'message' => "This room sleeps {$limit} guest(s) for {$rooms} room(s). Add a room or reduce guests.", 'quote' => null];
            }
        }

        $check = $this->inventory->checkAvailability((int) $room->id, $checkIn, $checkOut, $rooms);
        if (! $check['is_available']) {
            return ['ok' => false, 'message' => $check['reason'] ?? 'No room is free for these dates.', 'quote' => null];
        }

        return ['ok' => true, 'message' => null, 'quote' => $this->calculator->quote($property, $room, $checkIn, $checkOut, $rooms, $guests)];
    }

    /**
     * @param array{guest_name:string,guest_phone:string,guest_email?:?string,check_in:string,check_out:string,rooms?:int,guests:int,payment_received?:bool,special_requests?:?string} $data
     *
     * @throws \DomainException when the stay cannot be sold
     */
    public function create(Property $property, Room $room, array $data, User $actor): Booking
    {
        $checkIn  = Carbon::parse($data['check_in'])->toDateString();
        $checkOut = Carbon::parse($data['check_out'])->toDateString();
        $rooms    = max(1, (int) ($data['rooms'] ?? 1));
        $guests   = max(1, (int) $data['guests']);
        $paid     = (bool) ($data['payment_received'] ?? false);

        // Answered from here when it can be; the hotel's PMS is asked only for a stay that looks free.
        $check = $this->quote($property, $room, $checkIn, $checkOut, $rooms, $guests);
        if (! $check['ok']) {
            throw new \DomainException((string) $check['message']);
        }
        $pmsHold = $this->guard->hold($room, $checkIn, $checkOut, $rooms);

        $save = fn () => DB::transaction(function () use ($property, $room, $data, $checkIn, $checkOut, $rooms, $guests, $paid, $pmsHold) {
            // Serialise with website checkouts for this room type; availability is read under the lock.
            Room::whereKey($room->id)->lockForUpdate()->first();

            $result = $this->quote($property, $room, $checkIn, $checkOut, $rooms, $guests);
            if (! $result['ok']) {
                throw new \DomainException((string) $result['message']);
            }
            $quote = $result['quote'];

            $email = strtolower(trim((string) ($data['guest_email'] ?? '')));

            $booking = Booking::create([
                'booking_reference'     => $this->reference(),
                'property_id'           => $property->id,
                'room_id'               => $room->id,
                'user_id'               => null,
                'guest_name'            => trim($data['guest_name']),
                'guest_email'           => $email !== '' ? $email : null,
                'guest_phone'           => trim($data['guest_phone']),
                'check_in'              => $checkIn,
                'check_out'             => $checkOut,
                'guests'                => $guests,
                'rooms_count'           => $rooms,
                'nights'                => $quote['nights'],
                'price_per_night'       => $quote['price_per_night'],
                'subtotal'              => $quote['subtotal'],
                'tax_amount'            => $quote['tax_amount'],
                'service_charge_amount' => $quote['service_charge_amount'] ?: null,
                'is_refundable'         => $quote['is_refundable'],
                'total_price'           => $quote['total'],
                'total_amount'          => $quote['total'],
                'currency'              => 'BDT',
                'payment_method'        => 'cash',
                'payment_status'        => $paid ? 'paid' : 'unpaid',
                'status'                => 'confirmed',
                'booking_status'        => 'confirmed',
                'special_requests'      => $data['special_requests'] ?? null,
                'discount_amount'       => 0,
                'commission_rate'       => $quote['commission_rate'],
                'commission_amount'     => $quote['commission_amount'],
                'vendor_payout_amount'  => $quote['vendor_payout'],
                'vendor_discount_amount' => $quote['vendor_discount'],
            ]);

            if ($pmsHold) {
                $this->pms->touch($booking, $pmsHold);
            }

            return $booking;
        });

        try {
            $booking = $save();
        } catch (\Throwable $e) {
            $this->guard->release($room, $pmsHold);
            throw $e;
        }

        $this->inventory->lockAndDeduct($booking);

        if ($paid) {
            try {
                AccountingService::recordBookingLedger($booking, 'cash');
            } catch (\Throwable $e) {
                Log::error("Ledger entry failed for manual booking {$booking->booking_reference}: " . $e->getMessage());
            }
        }

        $booking->loadMissing(['property', 'room']);
        $this->lifecycle->sendConfirmation($booking);

        try {
            ActivityLog::create([
                'user_id'     => $actor->id,
                'user_name'   => $actor->name,
                'action'      => 'booking_created_manually',
                'model_type'  => 'Booking',
                'model_id'    => $booking->id,
                'description' => "Booking #{$booking->booking_reference} entered by staff for {$booking->guest_name} at {$property->name}",
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            // The audit trail must never undo a reservation that was taken.
        }

        return $booking;
    }

    private function reference(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $reference = 'PRM-' . date('Y') . '-' . Str::upper(Str::random(8));
            if (! Booking::where('booking_reference', $reference)->exists()) {
                return $reference;
            }
        }

        throw new \DomainException('Could not allocate a booking reference. Please try again.');
    }
}
