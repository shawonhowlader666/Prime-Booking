<?php

namespace App\Services;

use App\Exceptions\ActionNotAllowed;
use App\Models\Folio;
use App\Models\FolioItem;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The only place that writes charges and payments. Totals are always the sum of the rows,
 * and the booking always shows the same numbers as its bill.
 */
class FolioBillingService
{
    public function openFolio(Reservation $reservation): Folio
    {
        return Folio::firstOrCreate(
            ['hotel_id' => $reservation->hotel_id, 'reservation_id' => $reservation->id],
            ['folio_number' => 'FOL-'.$reservation->reservation_code, 'status' => 'OPEN'],
        );
    }

    /**
     * Add a charge (food, laundry, room service...). A discount is stored as a negative amount.
     */
    public function addItem(Folio $folio, array $data, ?User $actor = null): FolioItem
    {
        return DB::transaction(function () use ($folio, $data, $actor) {
            $folio = $this->lockOpen($folio);
            $quantity = (int) ($data['quantity'] ?? 1);
            $unitPrice = round((float) $data['unit_price'], 2);

            if ($data['item_type'] === 'DISCOUNT') {
                $unitPrice = -abs($unitPrice);
                if (abs($unitPrice * $quantity) > (float) $folio->total_charges) {
                    throw new ActionNotAllowed('The discount is larger than the bill.');
                }
            } elseif ($unitPrice < 0 && $data['item_type'] !== 'ADJUSTMENT') {
                throw new ActionNotAllowed('A charge cannot be negative. Use a discount instead.');
            }

            $item = FolioItem::create([
                'hotel_id' => $folio->hotel_id,
                'folio_id' => $folio->id,
                'item_type' => $data['item_type'],
                'description' => $data['description'],
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'total_amount' => round($unitPrice * $quantity, 2),
                'posted_by_user_id' => $actor?->id,
                'posted_at' => now(),
                'service_date' => $data['service_date'] ?? null,
                'service_charge_amount' => $data['service_charge_amount'] ?? 0,
                'tax_amount' => $data['tax_amount'] ?? 0,
            ]);

            $this->refreshTotals($folio);
            AuditService::log($folio->hotel_id, 'FOLIO_CHARGE_POSTED', $item, actor: $actor);

            return $item;
        });
    }

    /**
     * Record money received. The same idempotency key always returns the first payment.
     */
    public function recordPayment(Folio $folio, array $data, ?User $actor = null): Payment
    {
        return DB::transaction(function () use ($folio, $data, $actor) {
            $folio = Folio::whereKey($folio->id)->lockForUpdate()->firstOrFail();
            $key = $data['idempotency_key'] ?? null;

            if ($key && $existing = Payment::where('hotel_id', $folio->hotel_id)->where('idempotency_key', $key)->first()) {
                return $existing;
            }
            if ($folio->status !== 'OPEN') {
                throw new ActionNotAllowed('This bill is closed.');
            }

            $payment = Payment::create([
                'hotel_id' => $folio->hotel_id,
                'folio_id' => $folio->id,
                'reservation_id' => $folio->reservation_id,
                'payment_method' => $data['payment_method'],
                'amount' => round((float) $data['amount'], 2),
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'idempotency_key' => $key,
                'status' => 'SUCCESS',
                'processed_by_user_id' => $actor?->id,
            ]);

            $this->refreshTotals($folio);
            $this->settleIfDone($folio);
            AuditService::log($folio->hotel_id, 'PAYMENT_COLLECTED', $payment, actor: $actor);

            return $payment;
        });
    }

    /**
     * Most that can be given back: what the hotel owes the guest, but never more than the hotel itself
     * received. Money Prime Booking collected is returned by Prime Booking.
     */
    public function refundable(Folio $folio): float
    {
        $received = (float) $folio->payments()->where('status', 'SUCCESS')
            ->where('payment_method', '!=', PrimeBooking\OtaBookingService::PAYMENT_METHOD)->sum('amount');

        return $folio->status === 'OPEN' ? max(0.0, round(min(-(float) $folio->balance, $received), 2)) : 0.0;
    }

    /**
     * Record money given back to the guest, as a payment below zero: the first payment stays as it was.
     */
    public function refund(Folio $folio, array $data, ?User $actor = null): Payment
    {
        return DB::transaction(function () use ($folio, $data, $actor) {
            $folio = Folio::whereKey($folio->id)->lockForUpdate()->firstOrFail();
            if ($existing = Payment::where('hotel_id', $folio->hotel_id)->where('idempotency_key', $data['idempotency_key'])->first()) {
                return $existing;
            }
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0 || $amount > $this->refundable($folio)) {
                throw new ActionNotAllowed(__('You can give back up to :amount.', ['amount' => Money::format($this->refundable($folio))]));
            }

            $payment = Payment::create([
                'hotel_id' => $folio->hotel_id,
                'folio_id' => $folio->id,
                'reservation_id' => $folio->reservation_id,
                'payment_method' => $data['payment_method'],
                'amount' => -$amount,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'idempotency_key' => $data['idempotency_key'],
                'status' => 'SUCCESS',
                'processed_by_user_id' => $actor?->id,
            ]);

            $this->refreshTotals($folio);
            $this->settleIfDone($folio);
            AuditService::log($folio->hotel_id, 'PAYMENT_REFUNDED', $payment, actor: $actor);

            return $payment;
        });
    }

    /** A bill closes by itself when the stay is over and nobody owes anything. */
    private function settleIfDone(Folio $folio): void
    {
        $over = Reservation::whereKey($folio->reservation_id)->whereNotIn('status', Reservation::HOLDS_ROOM)->exists();
        if ($over && $folio->status === 'OPEN' && round((float) $folio->balance, 2) === 0.0) {
            $folio->update(['status' => 'SETTLED', 'closed_at' => now()]);
        }
    }

    /**
     * Put one room charge per night on the bill so the nights add up to exactly $total.
     * Nights before $fixedBefore stay as they are; the rest of the total is spread over the later nights.
     */
    public function setRoomCharges(Reservation $reservation, float $total, ?string $fixedBefore = null, ?User $actor = null): void
    {
        $folio = $this->lockOpen($this->openFolio($reservation));
        $nights = $reservation->nights();
        $charges = $folio->items()->where('item_type', 'ROOM_CHARGE')->whereNotNull('service_date');

        $fixed = $fixedBefore ? (clone $charges)->where('service_date', '<', $fixedBefore)->get() : collect();
        (clone $charges)->whereNotIn('id', $fixed->pluck('id'))->delete();

        $openNights = array_values(array_diff($nights, $fixed->map(fn ($i) => $i->service_date->toDateString())->all()));
        $cents = (int) round(($total - (float) $fixed->sum('total_amount')) * 100);

        if ($openNights !== []) {
            $share = intdiv($cents, count($openNights));
            $rest = $cents - $share * count($openNights);
            $room = $reservation->room?->room_number;

            foreach ($openNights as $i => $night) {
                // The last night carries the leftover paisa.
                $amount = ($share + ($i === count($openNights) - 1 ? $rest : 0)) / 100;
                $inside = PricingService::taxInside($reservation->hotel, $amount);
                FolioItem::create([
                    'service_charge_amount' => $inside['service'],
                    'tax_amount' => $inside['tax'],
                    'hotel_id' => $folio->hotel_id,
                    'folio_id' => $folio->id,
                    'item_type' => 'ROOM_CHARGE',
                    'description' => ($room ? "Room {$room}" : 'Room').', night of '.CarbonImmutable::parse($night)->format('d M Y'),
                    'unit_price' => $amount,
                    'quantity' => 1,
                    'total_amount' => $amount,
                    'posted_by_user_id' => $actor?->id,
                    'posted_at' => now(),
                    'service_date' => $night,
                ]);
            }
        }

        $this->refreshTotals($folio);
    }

    /** Recount the bill from its rows and copy the result to the booking. */
    public function refreshTotals(Folio $folio): void
    {
        $folio->recalculateBalance();

        Reservation::whereKey($folio->reservation_id)->first()?->fill([
            'total_amount' => $folio->total_charges,
            'paid_amount' => $folio->total_payments,
            'balance_amount' => $folio->balance,
        ])->save();
    }

    private function lockOpen(Folio $folio): Folio
    {
        $folio = Folio::whereKey($folio->id)->lockForUpdate()->firstOrFail();
        if ($folio->status !== 'OPEN') {
            throw new ActionNotAllowed('This bill is closed.');
        }

        return $folio;
    }
}
