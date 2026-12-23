<?php

namespace App\Services;

use App\Exceptions\ActionNotAllowed;
use App\Exceptions\NoRoomAvailable;
use App\Models\Guest;
use App\Models\HousekeepingTask;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The life of a booking: created, changed, checked in, checked out, cancelled, no-show.
 */
class ReservationService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly FolioBillingService $billing,
    ) {}

    /**
     * Create a booking. Fails when the room or the room type is full on any night.
     *
     * $data['allow_overbooking'] is only for bookings Prime Booking has already sold: they are
     * kept and flagged, because refusing them would leave a paid guest without a record.
     */
    public function createReservation(array $data, ?User $actor = null): Reservation
    {
        return DB::transaction(function () use ($data, $actor) {
            $hotelId = (int) $data['hotel_id'];
            $key = $data['idempotency_key'] ?? null;

            if ($key && $existing = Reservation::where('hotel_id', $hotelId)->where('idempotency_key', $key)->first()) {
                return $existing->load(['guest', 'room', 'roomType', 'folio']);
            }

            [$checkIn, $checkOut] = $this->stayDates($data['check_in_date'], $data['check_out_date']);
            $type = $this->availability->lockType($hotelId, (int) $data['room_type_id']);
            $overbooked = false;

            try {
                $this->availability->assertFree($type, $checkIn, $checkOut, ignoreHoldToken: $data['hold_token'] ?? null);
            } catch (NoRoomAvailable $e) {
                if (empty($data['allow_overbooking'])) {
                    throw $e;
                }
                $overbooked = true;
            }

            $room = null;
            if (! empty($data['room_id'])) {
                $room = $this->lockRoom($hotelId, (int) $data['room_id']);
                $this->assertRoomFits($room, $type->id, $checkIn, $checkOut);
            }

            $total = round((float) ($data['total_amount'] ?? 0), 2);
            $paid = round((float) ($data['paid_amount'] ?? 0), 2);

            $reservation = Reservation::create([
                'hotel_id' => $hotelId,
                'reservation_code' => $this->newCode(),
                'guest_id' => $this->resolveGuest($hotelId, $data)->id,
                'room_id' => $room?->id,
                'room_type_id' => $type->id,
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'adults' => $data['adults'] ?? 1,
                'children' => $data['children'] ?? 0,
                'status' => 'CONFIRMED',
                'source' => $data['source'] ?? 'DIRECT_WALKIN',
                'special_requests' => $data['special_requests'] ?? null,
                'idempotency_key' => $key ?? (string) Str::uuid(),
                'ota_reference' => $data['ota_reference'] ?? null,
                'ota_unit' => $data['ota_unit'] ?? null,
                'ota_version' => $data['ota_version'] ?? null,
                'is_overbooked' => $overbooked,
                'agent_id' => $data['agent_id'] ?? null,
                'promo_code' => $data['promo_code'] ?? null,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'group_code' => $data['group_code'] ?? null,
            ]);

            $this->billing->setRoomCharges($reservation, $total, actor: $actor);

            if ($paid > 0) {
                $this->billing->recordPayment($this->billing->openFolio($reservation), [
                    'payment_method' => $data['payment_method'] ?? 'CASH',
                    'amount' => $paid,
                    'transaction_reference' => $data['payment_reference'] ?? null,
                    'idempotency_key' => 'advance:'.$reservation->id,
                ], $actor);
            }

            return $this->finish($reservation, 'RESERVATION_CREATED', $actor);
        });
    }

    /**
     * Book several rooms of one type for one guest. All rooms are saved or none. Money is for the whole
     * group and is shared out to the last paisa; each room has its own bill.
     *
     * @return \Illuminate\Support\Collection<int, Reservation>
     */
    public function createGroup(array $data, int $rooms, ?User $actor = null): \Illuminate\Support\Collection
    {
        $total = Money::split((float) $data['total_amount'], $rooms);
        $paid = Money::split((float) ($data['paid_amount'] ?? 0), $rooms);
        $discount = Money::split((float) ($data['discount_amount'] ?? 0), $rooms);

        return DB::transaction(function () use ($data, $rooms, $actor, $total, $paid, $discount) {
            $made = collect();
            for ($i = 0; $i < $rooms; $i++) {
                $made->push($this->createReservation([
                    ...$data,
                    'room_id' => null,
                    'guest_id' => $made->first()?->guest_id ?? ($data['guest_id'] ?? null),
                    'group_code' => $data['idempotency_key'],
                    'idempotency_key' => $data['idempotency_key'].($i ? ":{$i}" : ''),
                    'total_amount' => $total[$i],
                    'paid_amount' => $paid[$i],
                    'discount_amount' => $discount[$i],
                ], $actor));
            }

            return $made;
        });
    }

    /**
     * Change dates, room type or price. Nights already slept keep their price.
     */
    public function changeStay(Reservation $reservation, array $data, ?User $actor = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $data, $actor) {
            $reservation = $this->lock($reservation);
            $this->assertStatus($reservation, Reservation::HOLDS_ROOM, 'changed');
            $old = $reservation->toArray();

            [$checkIn, $checkOut] = $this->stayDates(
                $data['check_in_date'] ?? $reservation->check_in_date,
                $data['check_out_date'] ?? $reservation->check_out_date,
            );
            $today = CarbonImmutable::today()->toDateString();
            $inHouse = $reservation->status === 'CHECKED_IN';

            if ($inHouse && $checkIn !== $reservation->check_in_date->toDateString()) {
                throw new ActionNotAllowed('The guest has already checked in, so the check-in date cannot change.');
            }

            $type = $this->availability->lockType($reservation->hotel_id, (int) ($data['room_type_id'] ?? $reservation->room_type_id));
            $overbooked = false;
            try {
                $this->availability->assertFree($type, $checkIn, $checkOut, 1, $reservation->id, $data['hold_token'] ?? null);
            } catch (NoRoomAvailable $e) {
                if (empty($data['allow_overbooking'])) {
                    throw $e;
                }
                $overbooked = true;
            }

            $room = $reservation->room;
            if ($room && ($room->room_type_id !== $type->id || ! $this->availability->roomIsFree($room, $checkIn, $checkOut, $reservation->id))) {
                if ($inHouse) {
                    throw new NoRoomAvailable(__('Room :room_number is booked for another guest on those nights. Move the guest first.', ['room_number' => $room->room_number]));
                }
                $reservation->room_id = null; // reception picks another room before check-in
            }

            // Without a new price, keep the same average price for each night.
            $roomTotal = (float) $reservation->folio?->items()->where('item_type', 'ROOM_CHARGE')->sum('total_amount');
            $newNights = (int) CarbonImmutable::parse($checkIn)->diffInDays($checkOut);
            $total = isset($data['total_amount'])
                ? (float) $data['total_amount']
                : round($roomTotal / max(1, count($reservation->nights())) * $newNights, 2);

            $reservation->fill([
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'room_type_id' => $type->id,
                'adults' => $data['adults'] ?? $reservation->adults,
                'children' => $data['children'] ?? $reservation->children,
                'special_requests' => $data['special_requests'] ?? $reservation->special_requests,
                'is_overbooked' => $overbooked,
            ])->save();

            $this->billing->setRoomCharges($reservation->unsetRelation('room'), $total, $inHouse ? $today : null, $actor);

            return $this->finish($reservation, 'RESERVATION_CHANGED', $actor, $old);
        });
    }

    /** Give the booking a room, or move an in-house guest. The price does not change. */
    public function assignRoom(Reservation $reservation, int $roomId, ?User $actor = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $roomId, $actor) {
            $reservation = $this->lock($reservation);
            $this->assertStatus($reservation, Reservation::HOLDS_ROOM, 'given a room');
            $old = $reservation->toArray();
            $room = $this->lockRoom($reservation->hotel_id, $roomId);
            $from = $reservation->check_in_date->toDateString();
            $to = $reservation->check_out_date->toDateString();

            if ($room->room_type_id !== $reservation->room_type_id) {
                $type = $this->availability->lockType($reservation->hotel_id, $room->room_type_id);
                $this->availability->assertFree($type, $from, $to, 1, $reservation->id);
            }
            $this->assertRoomFits($room, $room->room_type_id, $from, $to, $reservation->id);

            $previous = $reservation->room;
            if ($reservation->status === 'CHECKED_IN' && $previous?->id !== $room->id) {
                $this->assertRoomReady($room);
                $room->update(['status' => 'OCCUPIED']);
                if ($previous) {
                    $this->sendToCleaning($previous);
                }
            }

            $reservation->fill(['room_id' => $room->id, 'room_type_id' => $room->room_type_id])->save();

            return $this->finish($reservation, 'ROOM_ASSIGNED', $actor, $old);
        });
    }

    public function checkIn(Reservation $reservation, ?User $actor = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor) {
            $reservation = $this->lock($reservation);
            if ($reservation->status === 'CHECKED_IN') {
                return $reservation->load(['room', 'guest', 'folio']);
            }
            $this->assertStatus($reservation, ['CONFIRMED'], 'checked in');

            $today = CarbonImmutable::today()->toDateString();
            if ($reservation->check_in_date->toDateString() > $today) {
                throw new ActionNotAllowed(__('This booking starts on :date. Change the dates to check in earlier.', ['date' => $reservation->check_in_date->format('d M Y')]));
            }
            if ($reservation->check_out_date->toDateString() <= $today) {
                throw new ActionNotAllowed('The dates of this booking have passed. Change the dates first.');
            }

            if (! $reservation->room_id) {
                $type = $this->availability->lockType($reservation->hotel_id, $reservation->room_type_id);
                $free = $this->availability->freeRooms($type, $today, $reservation->check_out_date->toDateString(), $reservation->id)
                    ->firstWhere('status', 'AVAILABLE');
                if (! $free) {
                    throw new NoRoomAvailable(__('No :name room is ready. Clean a room or choose another one.', ['name' => $type->name]));
                }
                $reservation->room_id = $free->id;
            }

            $room = $this->lockRoom($reservation->hotel_id, $reservation->room_id);
            $this->assertRoomReady($room);
            $room->update(['status' => 'OCCUPIED']);

            $reservation->fill(['status' => 'CHECKED_IN', 'checked_in_at' => now(), 'is_overbooked' => false])->save();

            return $this->finish($reservation, 'GUEST_CHECKED_IN', $actor);
        });
    }

    /**
     * @param  bool  $allowDue  Let the guest leave with an unpaid bill. The bill stays open.
     */
    public function checkOut(Reservation $reservation, ?User $actor = null, bool $allowDue = false): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor, $allowDue) {
            $reservation = $this->lock($reservation);
            if ($reservation->status === 'CHECKED_OUT') {
                return $reservation->load(['room', 'guest', 'folio']);
            }
            $this->assertStatus($reservation, ['CHECKED_IN'], 'checked out');

            $folio = $reservation->folio;
            $due = (float) ($folio?->balance ?? 0);
            if ($due > 0 && ! $allowDue) {
                throw new ActionNotAllowed(__(':amount is still unpaid. Take the payment before check-out.', ['amount' => Money::format($due)]));
            }

            $reservation->fill(['status' => 'CHECKED_OUT', 'checked_out_at' => now()])->save();
            if ($reservation->room) {
                $this->sendToCleaning($reservation->room);
            }
            // A negative balance is money owed to the guest, so that bill stays open too.
            if ($folio && $due == 0.0) {
                $folio->update(['status' => 'SETTLED', 'closed_at' => now()]);
            }

            return $this->finish($reservation, 'GUEST_CHECKED_OUT', $actor);
        });
    }

    /** @param  float  $fee  Amount the hotel keeps; the rest of the room charge comes off the bill. */
    public function cancel(Reservation $reservation, string $reason, float $fee = 0, ?User $actor = null): Reservation
    {
        return $this->release($reservation, 'CANCELLED', $reason, $fee, $actor);
    }

    public function markNoShow(Reservation $reservation, float $fee = 0, ?User $actor = null): Reservation
    {
        if ($reservation->check_in_date->isAfter(today())) {
            throw new ActionNotAllowed('The guest is not due yet.');
        }

        return $this->release($reservation, 'NO_SHOW', 'Guest did not arrive', $fee, $actor);
    }

    private function release(Reservation $reservation, string $status, string $reason, float $fee, ?User $actor): Reservation
    {
        return DB::transaction(function () use ($reservation, $status, $reason, $fee, $actor) {
            $reservation = $this->lock($reservation);
            if ($reservation->status === $status) {
                return $reservation->load(['room', 'guest', 'folio']);
            }
            $this->assertStatus($reservation, ['CONFIRMED'], $status === 'CANCELLED' ? 'cancelled' : 'marked as no-show');

            $folio = $this->billing->openFolio($reservation);
            $charged = (float) $folio->items()->sum('total_amount');
            $fee = round($fee, 2);
            if ($fee < 0 || $fee > $charged) {
                throw new ActionNotAllowed('The fee must be between 0 and the bill total.');
            }
            // Charges are reversed with a new line, never deleted: the bill keeps its history.
            if ($charged - $fee != 0.0) {
                $this->billing->addItem($folio, [
                    'item_type' => 'ADJUSTMENT',
                    'description' => ($status === 'CANCELLED' ? 'Cancelled' : 'No-show').($fee > 0 ? ', fee kept' : ''),
                    'unit_price' => -($charged - $fee),
                    // The cancelled part of the price takes its VAT and service charge with it.
                    'service_charge_amount' => -round((float) $folio->items()->sum('service_charge_amount') * ($charged - $fee) / $charged, 2),
                    'tax_amount' => -round((float) $folio->items()->sum('tax_amount') * ($charged - $fee) / $charged, 2),
                ], $actor);
            }

            $folio->refresh();
            if ((float) $folio->balance === 0.0) {
                $folio->update(['status' => $fee > 0 ? 'SETTLED' : 'VOID', 'closed_at' => now()]);
            }

            $reservation->refresh()->fill([
                'status' => $status,
                'cancellation_reason' => $reason,
                'is_overbooked' => false,
                $status === 'CANCELLED' ? 'cancelled_at' : 'no_show_at' => now(),
            ])->save();

            return $this->finish($reservation, "RESERVATION_{$status}", $actor);
        });
    }

    private function lock(Reservation $reservation): Reservation
    {
        return Reservation::where('hotel_id', $reservation->hotel_id)->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
    }

    private function lockRoom(int $hotelId, int $roomId): Room
    {
        return Room::where('hotel_id', $hotelId)->whereKey($roomId)->lockForUpdate()->firstOrFail();
    }

    /** @return array{string, string} */
    private function stayDates(mixed $in, mixed $out): array
    {
        $in = CarbonImmutable::parse($in)->startOfDay();
        $out = CarbonImmutable::parse($out)->startOfDay();
        if ($out->lte($in)) {
            throw new ActionNotAllowed('Check-out must be after check-in.');
        }

        return [$in->toDateString(), $out->toDateString()];
    }

    private function assertRoomFits(Room $room, int $roomTypeId, string $from, string $to, ?int $ignoreReservationId = null): void
    {
        if ($room->room_type_id !== $roomTypeId) {
            throw new NoRoomAvailable(__('Room :room_number is a different room type.', ['room_number' => $room->room_number]));
        }
        if (! $room->is_active || in_array($room->status, AvailabilityService::NOT_SELLABLE, true)) {
            throw new NoRoomAvailable(__('Room :room_number is out of service.', ['room_number' => $room->room_number]));
        }
        if (! $this->availability->roomIsFree($room, $from, $to, $ignoreReservationId)) {
            throw new NoRoomAvailable(__('Room :room_number is already booked for the selected dates.', ['room_number' => $room->room_number]));
        }
    }

    private function assertRoomReady(Room $room): void
    {
        if ($room->status !== 'AVAILABLE') {
            throw new ActionNotAllowed(__('Room :room_number is not ready (:status).', ['room_number' => $room->room_number, 'status' => __(ucfirst(strtolower(str_replace('_', ' ', $room->status))))]));
        }
    }

    private function assertStatus(Reservation $reservation, array $allowed, string $action): void
    {
        if (! in_array($reservation->status, $allowed, true)) {
            $status = strtolower(str_replace('_', ' ', $reservation->status));
            throw new ActionNotAllowed(__('This booking is :status, so it cannot be :action.', ['status' => __($status), 'action' => __($action)]));
        }
    }

    private function sendToCleaning(Room $room): void
    {
        $room->update(['status' => 'DIRTY', 'cleanliness' => 'DIRTY']);

        HousekeepingTask::create([
            'hotel_id' => $room->hotel_id,
            'room_id' => $room->id,
            'priority' => 'HIGH',
            'status' => 'PENDING',
            'notes' => 'Checkout cleaning required for Room '.$room->room_number,
        ]);
    }

    private function resolveGuest(int $hotelId, array $data): Guest
    {
        if (! empty($data['guest_id'])) {
            return Guest::where('hotel_id', $hotelId)->findOrFail($data['guest_id']);
        }

        return Guest::create([
            'hotel_id' => $hotelId,
            'first_name' => $data['guest_first_name'],
            'last_name' => $data['guest_last_name'] ?? null,
            'email' => $data['guest_email'] ?? null,
            'phone' => $data['guest_phone'] ?? null,
            'id_type' => $data['guest_id_type'] ?? 'NID',
            'id_number_encrypted' => $data['guest_id_number'] ?? null,
            'address' => $data['guest_address'] ?? null,
        ]);
    }

    private function newCode(): string
    {
        do {
            $code = 'RES-'.strtoupper(Str::random(8));
        } while (Reservation::withoutGlobalScopes()->where('reservation_code', $code)->exists());

        return $code;
    }

    private function finish(Reservation $reservation, string $action, ?User $actor, ?array $old = null): Reservation
    {
        $reservation = $reservation->fresh();
        AuditService::log($reservation->hotel_id, $action, $reservation, $old, actor: $actor);

        return $reservation->load(['guest', 'room', 'roomType', 'folio']);
    }
}
