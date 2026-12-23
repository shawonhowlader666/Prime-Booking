<?php

declare(strict_types=1);

namespace App\Services\Trips;

use App\Models\TripBooking;
use App\Models\TripPayment;
use App\Models\TripPost;
use App\Models\User;
use App\Services\Booking\BookingLifecycleService;
use App\Services\Payment\BkashPaymentService;
use App\Services\Payment\SSLCommerzPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Trip Board payments. Nothing is marked paid until the gateway itself confirmed it to our
 * server, for the amount we asked. Settling the same payment twice changes nothing.
 */
class TripPaymentService
{
    public function __construct(
        private readonly SSLCommerzPaymentService $ssl,
        private readonly BkashPaymentService $bkash,
        private readonly TripBookingService $bookings,
    ) {}

    /** @return array<string, string> gateway => label */
    public function gateways(): array
    {
        $simulated = BookingLifecycleService::simulationAllowed();

        return array_filter([
            'sslcommerz' => $simulated || $this->ssl->isConfigured() ? 'Card / bKash / Nagad / Rocket' : null,
            'bkash'      => $simulated || $this->bkash->isConfigured() ? 'bKash' : null,
        ]);
    }

    public function forBooking(TripBooking $booking, string $gateway): TripPayment
    {
        if ($booking->status !== TripBooking::AWAITING_PAYMENT || ! $booking->hold_expires_at?->isFuture()) {
            throw new TripActionException(__('The time to pay for these seats is over. Please book again.'));
        }

        return $this->open($booking->user, 'booking', $booking->total_amount, $gateway, ['trip_post_id' => $booking->trip_post_id, 'trip_booking_id' => $booking->id]);
    }

    public function forBoost(TripPost $trip, int $days, string $gateway): TripPayment
    {
        if (! TripSettings::boostEnabled() || ! $trip->acceptsBookings()) {
            throw new TripActionException(__('Only a live trip can be boosted.'));
        }

        return $this->open($trip->user, 'boost', $days * TripSettings::boostPrice(), $gateway, ['trip_post_id' => $trip->id, 'boost_days' => $days]);
    }

    public function forCommission(User $user, string $gateway): TripPayment
    {
        $owes = TripWallet::of($user->id)['owes'];
        if ($owes <= 0) {
            throw new TripActionException(__('You do not owe any commission.'));
        }

        return $this->open($user, 'commission', $owes, $gateway);
    }

    private function open(User $user, string $purpose, float $amount, string $gateway, array $links = []): TripPayment
    {
        if (! isset($this->gateways()[$gateway])) {
            throw new TripActionException(__('Online payment is not available right now.'));
        }

        return TripPayment::create($links + [
            'reference' => $this->bookings->reference('TPY'), 'purpose' => $purpose, 'user_id' => $user->id,
            'amount' => round($amount, 2), 'gateway' => $gateway, 'status' => TripPayment::INITIATED,
        ]);
    }

    /** The gateway page to send the payer to. */
    public function start(TripPayment $payment): string
    {
        $user   = $payment->user;
        $charge = [
            'reference'   => $payment->reference,
            'amount'      => $payment->amount,
            'name'        => $payment->booking?->passenger_name ?: $user->name,
            'email'       => $user->email,
            'phone'       => $payment->booking?->passenger_phone ?: ($payment->trip?->contact_phone ?: $user->phone),
            'description' => $payment->purposeLabel() . ($payment->trip ? ' - ' . $payment->trip->title : ''),
        ];

        if ($payment->gateway === 'bkash' && $this->bkash->isConfigured()) {
            $created = $this->bkash->createCharge($charge, route('trip-board.pay.bkash'));
            if ($created['status'] === 'success') {
                $payment->update(['gateway_payment_id' => $created['paymentID']]);

                return $created['bkashURL'];
            }
        } elseif ($payment->gateway === 'sslcommerz' && $this->ssl->isConfigured()) {
            $session = $this->ssl->initiateCharge(
                $charge, route('trip-board.pay.ssl.return', 'success'), route('trip-board.pay.ssl.return', 'fail'),
                route('trip-board.pay.ssl.return', 'cancel'), route('trip-board.pay.ssl.ipn')
            );
            if ($session['status'] === 'success') {
                return $session['redirectUrl'];
            }
        }

        if (BookingLifecycleService::simulationAllowed()) {
            return route('trip-board.pay.simulate', $payment->reference);
        }

        $payment->update(['status' => TripPayment::FAILED, 'note' => 'The gateway did not start the payment.']);
        throw new TripActionException(__('The payment page could not be opened. Please try again.'));
    }

    /** Ask SSLCommerz about a val_id and settle the payment it belongs to. */
    public function verifySsl(string $valId): ?TripPayment
    {
        $data = $this->ssl->fetchValidation($valId);
        if (! $data || strtoupper((string) ($data['currency_type'] ?? 'BDT')) !== 'BDT') {
            return null;
        }

        $payment = TripPayment::where('gateway', 'sslcommerz')->where('reference', SSLCommerzPaymentService::referenceFromTranId((string) ($data['tran_id'] ?? '')))->first();
        if ($payment) {
            $this->settle($payment, (string) ($data['bank_tran_id'] ?? $data['tran_id']), (float) ($data['currency_amount'] ?? $data['amount'] ?? 0), $data);
        }

        return $payment;
    }

    public function verifyBkash(TripPayment $payment): void
    {
        $result = $this->bkash->executePayment((string) $payment->gateway_payment_id);

        if (($result['status'] ?? '') !== 'Completed' || $result['amount'] === null
            || ($result['invoice'] !== null && $result['invoice'] !== $payment->reference)) {
            $this->fail($payment, 'bKash did not confirm the payment.');

            return;
        }

        $this->settle($payment, (string) ($result['trxID'] ?: $payment->gateway_payment_id), (float) $result['amount'], $result['raw'] ?? []);
    }

    public function fail(TripPayment $payment, string $note): void
    {
        TripPayment::whereKey($payment->id)->where('status', TripPayment::INITIATED)->update(['status' => TripPayment::FAILED, 'note' => $note]);
    }

    public function settle(TripPayment $payment, string $txnId, float $amount, array $raw = []): void
    {
        $payment->refresh();
        if ($payment->isSettled()) {
            return;
        }

        if (abs($amount - $payment->amount) > 0.01) {
            Log::critical("Trip payment {$payment->reference}: expected {$payment->amount}, gateway reports {$amount}.");
            TripPayment::whereKey($payment->id)->whereIn('status', [TripPayment::INITIATED, TripPayment::FAILED])->update([
                'status' => TripPayment::REVIEW, 'txn_id' => $txnId, 'paid_at' => now(), 'gateway_response' => json_encode($raw),
                'note' => 'Gateway amount ' . number_format($amount, 2) . ' is not the amount asked.',
            ]);

            return;
        }

        if ($payment->purpose === 'booking') {
            $this->bookings->settlePayment($payment, $txnId, $raw);

            return;
        }

        DB::transaction(function () use ($payment, $txnId, $raw) {
            $trip    = $payment->purpose === 'boost' ? TripPost::whereKey($payment->trip_post_id)->lockForUpdate()->first() : null;
            $payment = TripPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->isSettled()) {
                return;
            }

            $status = TripPayment::PAID;
            if ($payment->purpose === 'boost') {
                if ($trip && $trip->isEditable()) {
                    // Days bought while a boost is running are added to its end.
                    $from = $trip->isBoosted() ? $trip->boosted_until : now();
                    $trip->update(['boosted_until' => $from->copy()->addDays($payment->boost_days)]);
                } else {
                    $status = TripPayment::REFUND_DUE;
                }
            }

            $payment->update([
                'status' => $status, 'txn_id' => $txnId, 'gateway_response' => $raw, 'paid_at' => now(),
                'note'   => $status === TripPayment::PAID ? null : 'The trip was already closed when the boost was paid.',
            ]);
        }, 3);
    }
}
