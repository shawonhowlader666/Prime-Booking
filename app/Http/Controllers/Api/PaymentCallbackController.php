<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Services\Booking\BookingLifecycleService;
use App\Services\Payment\BkashPaymentService;
use App\Services\Payment\SSLCommerzPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Server-to-server payment notification for apps and gateway webhooks:
 * POST /api/v1/payment/callback/{sslcommerz|bkash}
 *
 * The request body proves nothing by itself (anyone can POST "status=success").
 * The payment is looked up with the gateway, then handed to
 * BookingLifecycleService::confirmPayment(), the same path the web callbacks use.
 * That keeps one set of rules for every payment: row lock, amount check, an
 * expired booking is re-admitted only if its rooms are still free, and ledger,
 * points, inventory and e-mails are applied exactly once.
 */
class PaymentCallbackController extends Controller
{
    private const FAILED_STATUSES = ['failed', 'failure', 'cancel', 'cancelled', 'canceled', 'expired', 'declined'];

    public function __construct(
        private readonly BookingLifecycleService $lifecycle,
        private readonly SSLCommerzPaymentService $ssl,
        private readonly BkashPaymentService $bkash,
    ) {}

    public function handleCallback(Request $request, string $gateway): JsonResponse
    {
        $booking = $this->resolveBooking($request, $gateway);

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'No booking matches this payment.'], 404);
        }

        $status = strtolower((string) $request->input('status', $request->input('transactionStatus', '')));
        if (in_array($status, self::FAILED_STATUSES, true)) {
            return response()->json(['success' => false, 'message' => 'Payment transaction was not successful.'], 400);
        }

        $verified = $this->verifyWithGateway($request, $gateway, $booking);
        if ($verified === null) {
            Log::warning("Unverified payment callback rejected for {$booking->booking_reference}", ['gateway' => $gateway, 'ip' => $request->ip()]);
            return response()->json(['success' => false, 'message' => 'Payment could not be verified with the gateway.'], 400);
        }

        $outcome = $this->lifecycle->confirmPayment($booking, $gateway, $verified['txn_id'], $verified['amount'], $verified['raw']);
        $booking->refresh();

        $data = ['reference' => $booking->booking_reference, 'payment_status' => $booking->payment_status, 'status' => $booking->status];

        return match ($outcome) {
            BookingLifecycleService::PAID         => response()->json(['success' => true, 'message' => 'Payment verified and booking confirmed.', 'data' => $data]),
            BookingLifecycleService::ALREADY_PAID => response()->json(['success' => true, 'message' => 'Booking already processed and confirmed.', 'data' => $data]),
            BookingLifecycleService::NEEDS_REVIEW => response()->json(['success' => false, 'message' => 'Payment received, but the rooms were released. A refund is pending.', 'data' => $data], 202),
            default                               => response()->json(['success' => false, 'message' => 'The paid amount does not match the booking.', 'data' => $data], 422),
        };
    }

    /**
     * bKash: from the paymentID stored when the payment was created, never from a
     * reference in the request. SSLCommerz: from our own tran_id ("<reference>_<suffix>").
     */
    private function resolveBooking(Request $request, string $gateway): ?Booking
    {
        if ($gateway === 'bkash' && $request->filled('paymentID')) {
            $booking = PaymentTransaction::where('gateway_code', 'bkash')
                ->where('txn_id', (string) $request->input('paymentID'))
                ->first()?->booking;

            if ($booking) {
                return $booking;
            }
        }

        $reference = SSLCommerzPaymentService::referenceFromTranId(
            (string) ($request->input('tran_id') ?: $request->input('reference', ''))
        );

        return $reference !== '' ? Booking::where('booking_reference', $reference)->first() : null;
    }

    /**
     * Confirm the payment with the gateway itself.
     *
     * @return array{txn_id:?string,amount:?float,raw:array}|null null when it cannot be verified.
     */
    private function verifyWithGateway(Request $request, string $gateway, Booking $booking): ?array
    {
        if ($gateway === 'sslcommerz' && $request->filled('val_id')) {
            $data = $this->ssl->fetchValidation((string) $request->input('val_id'));

            if ($data
                && SSLCommerzPaymentService::referenceFromTranId((string) ($data['tran_id'] ?? '')) === $booking->booking_reference
                && strtoupper((string) ($data['currency_type'] ?? 'BDT')) === 'BDT') {
                return [
                    'txn_id' => (string) ($data['bank_tran_id'] ?? $data['tran_id']),
                    'amount' => (float) ($data['currency_amount'] ?? $data['amount'] ?? 0),
                    'raw'    => $data,
                ];
            }
        }

        if ($gateway === 'bkash' && $request->filled('paymentID')) {
            $result = $this->bkash->queryPayment((string) $request->input('paymentID'));

            if (($result['status'] ?? '') === 'Completed'
                && ($result['invoice'] ?? null) === $booking->booking_reference
                && ($result['amount'] ?? null) !== null) {
                return [
                    'txn_id' => (string) ($result['trxID'] ?: $request->input('paymentID')),
                    'amount' => (float) $result['amount'],
                    'raw'    => $result['raw'] ?? [],
                ];
            }
        }

        // Local development and automated tests only (see simulationAllowed()).
        if (BookingLifecycleService::simulationAllowed()) {
            return ['txn_id' => 'SIM-API-' . Str::upper(Str::random(10)), 'amount' => null, 'raw' => ['simulated' => true]];
        }

        return null;
    }
}
