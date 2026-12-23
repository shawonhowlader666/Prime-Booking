<?php

namespace App\Services\PrimeBooking;

use App\Exceptions\ActionNotAllowed;
use App\Models\Hotel;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\RoomHold;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\FolioBillingService;
use App\Services\ReservationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the hotel's copy of a Prime Booking booking equal to the original.
 *
 * Prime Booking always sends the whole booking, not a change. Applying it twice gives the same
 * result, and an older version that arrives late is ignored.
 */
class OtaBookingService
{
    public const SOURCE = 'PRIME_BOOKING_OTA';

    public const PAYMENT_METHOD = 'PRIME_BOOKING';

    public function __construct(
        private readonly ReservationService $reservations,
        private readonly FolioBillingService $billing,
        private readonly AvailabilityService $availability,
    ) {}

    /**
     * Keep rooms aside while the guest pays. Calling it again with the same token replaces the hold.
     *
     * @throws \App\Exceptions\NoRoomAvailable
     */
    public function hold(Hotel $hotel, array $data): RoomHold
    {
        return DB::transaction(function () use ($hotel, $data) {
            $type = $this->lockRoomType($hotel, $data['room_id']);
            $this->availability->assertFree($type, $data['check_in'], $data['check_out'], $data['units'], ignoreHoldToken: $data['token']);

            return RoomHold::updateOrCreate(
                ['hotel_id' => $hotel->id, 'token' => $data['token']],
                [
                    'room_type_id' => $type->id,
                    'check_in_date' => $data['check_in'],
                    'check_out_date' => $data['check_out'],
                    'units' => $data['units'],
                    'expires_at' => now()->addMinutes(config('pms.prime_booking.hold_minutes')),
                ],
            );
        });
    }

    public function releaseHold(Hotel $hotel, string $token): void
    {
        RoomHold::where('hotel_id', $hotel->id)->where('token', $token)->delete();
    }

    /** @return array{result: string, reservations: Collection<int, Reservation>} */
    public function apply(Hotel $hotel, string $reference, array $data): array
    {
        return DB::transaction(function () use ($hotel, $reference, $data) {
            $type = $this->lockRoomType($hotel, $data['room_id']);
            $existing = Reservation::where('hotel_id', $hotel->id)->where('ota_reference', $reference)
                ->lockForUpdate()->get()->keyBy('ota_unit');

            if ($existing->isNotEmpty() && $existing->max('ota_version') >= $data['version']) {
                return ['result' => 'already_applied', 'reservations' => $existing->values()];
            }

            $active = $data['status'] === 'confirmed';
            $units = $active ? $data['units'] : max($existing->keys()->max() ?? 0, $data['units']);
            $totals = $this->split($data['total'], $data['units']);
            $payments = $this->split($data['paid'], $data['units']);
            $fees = $this->split($data['fee'] ?? 0, $data['units']);
            $result = collect();

            for ($unit = 1; $unit <= max($units, $existing->keys()->max() ?? 0); $unit++) {
                $reservation = $existing->get($unit);
                $wanted = $active && $unit <= $data['units'];

                if (! $reservation && ! $wanted) {
                    continue; // cancelled before the hotel ever received it
                }

                if (! $reservation) {
                    $reservation = $this->reservations->createReservation([
                        ...$this->stay($data, $type->id),
                        'hotel_id' => $hotel->id,
                        'guest_first_name' => $data['guest']['name'],
                        'guest_email' => $data['guest']['email'] ?? null,
                        'guest_phone' => $data['guest']['phone'] ?? null,
                        'total_amount' => $totals[$unit - 1],
                        'source' => self::SOURCE,
                        'ota_reference' => $reference,
                        'ota_unit' => $unit,
                        'idempotency_key' => "ota:{$reference}:{$unit}",
                    ]);
                } elseif ($wanted) {
                    $reservation = $this->update($reservation, $data, $type->id, $totals[$unit - 1]);
                } elseif ($reservation->status === 'CONFIRMED') {
                    $fee = min($fees[$unit - 1] ?? 0, (float) $reservation->total_amount);
                    $reservation = $data['status'] === 'no_show'
                        ? $this->reservations->markNoShow($reservation, $fee)
                        : $this->reservations->cancel($reservation, 'Cancelled on Prime Booking', $fee);
                } elseif ($reservation->status === 'CHECKED_IN') {
                    throw new ActionNotAllowed('The guest is already in the hotel.');
                }

                $this->matchPayment($reservation, $payments[$unit - 1] ?? 0);
                Reservation::whereKey($reservation->id)->update(['ota_version' => $data['version']]);
                $result->push($reservation->fresh(['room']));
            }

            // The booking itself now keeps the room.
            $this->releaseHold($hotel, $data['hold_token'] ?? $reference);

            return ['result' => 'applied', 'reservations' => $result];
        });
    }

    private function update(Reservation $reservation, array $data, int $roomTypeId, float $total): Reservation
    {
        $stay = $this->stay($data, $roomTypeId);
        $guestName = trim($reservation->guest->first_name.' '.$reservation->guest->last_name);

        if ($guestName !== $data['guest']['name'] || $reservation->guest->phone !== ($data['guest']['phone'] ?? null)
            || $reservation->guest->email !== ($data['guest']['email'] ?? null)) {
            $reservation->guest->update([
                'first_name' => $data['guest']['name'],
                'last_name' => null,
                'email' => $data['guest']['email'] ?? null,
                'phone' => $data['guest']['phone'] ?? null,
            ]);
        }

        $roomTotal = (float) $reservation->folio->items()->where('item_type', 'ROOM_CHARGE')->sum('total_amount');
        $same = $reservation->check_in_date->toDateString() === $stay['check_in_date']
            && $reservation->check_out_date->toDateString() === $stay['check_out_date']
            && $reservation->room_type_id === $roomTypeId
            && abs($roomTotal - $total) < 0.005;

        // Reception may have moved the guest to a better room type; an unrelated update must not undo that.
        if ($same || $reservation->status === 'CHECKED_OUT') {
            return $reservation;
        }

        return $this->reservations->changeStay($reservation, [...$stay, 'total_amount' => $total]);
    }

    private function stay(array $data, int $roomTypeId): array
    {
        return [
            'room_type_id' => $roomTypeId,
            'check_in_date' => $data['check_in'],
            'check_out_date' => $data['check_out'],
            'adults' => max(1, intdiv($data['adults'] + $data['units'] - 1, $data['units'])),
            'children' => intdiv(($data['children'] ?? 0) + $data['units'] - 1, $data['units']),
            'special_requests' => $data['special_requests'] ?? null,
            'hold_token' => $data['hold_token'] ?? null,
            'allow_overbooking' => true,
        ];
    }

    /** Money Prime Booking collected (or gave back) for this booking, as one running balance. */
    private function matchPayment(Reservation $reservation, float $paid): void
    {
        $folio = $reservation->folio()->first();
        $recorded = (float) Payment::where('folio_id', $folio->id)
            ->where('payment_method', self::PAYMENT_METHOD)->where('status', 'SUCCESS')->sum('amount');
        $difference = round($paid - $recorded, 2);

        if ($difference != 0.0) {
            if ($folio->status !== 'OPEN') {
                $folio->update(['status' => 'OPEN', 'closed_at' => null]);
            }
            $this->billing->recordPayment($folio, [
                'payment_method' => self::PAYMENT_METHOD,
                'amount' => $difference,
                'transaction_reference' => $reservation->ota_reference,
            ]);
        }

        $folio->refresh();
        if ($folio->status === 'OPEN' && (float) $folio->balance === 0.0
            && in_array($reservation->fresh()->status, ['CANCELLED', 'NO_SHOW', 'CHECKED_OUT'], true)) {
            $folio->update(['status' => 'SETTLED', 'closed_at' => now()]);
        }
    }

    /** @return list<float> $units parts that add up to exactly $amount */
    private function split(float $amount, int $units): array
    {
        $cents = (int) round($amount * 100);
        $share = intdiv($cents, $units);
        $parts = array_fill(0, $units, $share / 100);
        $parts[$units - 1] = ($share + $cents - $share * $units) / 100;

        return $parts;
    }

    private function lockRoomType(Hotel $hotel, int $primeBookingRoomId): RoomType
    {
        return RoomType::where('hotel_id', $hotel->id)->where('prime_booking_room_id', $primeBookingRoomId)->lockForUpdate()->first()
            ?? throw new ActionNotAllowed(__('Room :primebookingroomid is not linked to a room type in the PMS.', ['primebookingroomid' => $primeBookingRoomId]));
    }
}
