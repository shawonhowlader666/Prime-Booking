<?php

declare(strict_types=1);

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\TripPayment;
use App\Services\Booking\BookingLifecycleService;
use App\Services\Payment\SSLCommerzPaymentService;
use App\Services\Trips\TripPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Where the gateways return to. SSLCommerz posts from its own domain without our session
 * cookie, so the payer is handed over to a signed result page.
 */
class TripPaymentController extends Controller
{
    public function __construct(private readonly TripPaymentService $payments) {}

    /** POST /trip-board/pay/ssl/{result} */
    public function sslReturn(Request $request, string $result): RedirectResponse
    {
        $payment = $result === 'success' ? $this->payments->verifySsl((string) $request->input('val_id', '')) : null;
        if (! $payment) {
            $reference = SSLCommerzPaymentService::referenceFromTranId((string) $request->input('tran_id', ''));
            $payment   = TripPayment::where('gateway', 'sslcommerz')->where('reference', $reference)->first();
        }

        return $payment ? $this->toResult($payment) : redirect()->route('trip-board.index');
    }

    /** POST /trip-board/pay/ssl-ipn — confirms even when the payer closed the browser. */
    public function sslIpn(Request $request): Response
    {
        if (in_array((string) $request->input('status'), ['VALID', 'VALIDATED'], true)) {
            $this->payments->verifySsl((string) $request->input('val_id', ''));
        }

        return response('IPN Processed');
    }

    /** GET /trip-board/pay/bkash */
    public function bkash(Request $request): RedirectResponse
    {
        $id      = (string) $request->query('paymentID', '');
        $payment = $id !== '' ? TripPayment::where('gateway', 'bkash')->where('gateway_payment_id', $id)->first() : null;
        if (! $payment) {
            return redirect()->route('trip-board.index')->with('error', __('We could not match this payment.'));
        }

        if ($request->query('status') === 'success' && ! $payment->isSettled()) {
            $this->payments->verifyBkash($payment);
        } else {
            $this->payments->fail($payment, 'Cancelled or failed at bKash.');
        }

        return $this->toResult($payment);
    }

    /** GET /trip-board/pay/result/{reference} (signed) */
    public function result(string $reference): View
    {
        return view('trips.payment-result', ['payment' => TripPayment::where('reference', $reference)->with(['trip', 'booking'])->firstOrFail()]);
    }

    /** Test payments: local and test machines only, never in production. */
    public function simulate(Request $request, string $reference): View|RedirectResponse
    {
        abort_unless(BookingLifecycleService::simulationAllowed(), 404);
        $payment = TripPayment::where('user_id', $request->user()->id)->where('reference', $reference)->firstOrFail();

        if ($request->isMethod('get')) {
            return view('trips.payment-simulate', compact('payment'));
        }

        $this->payments->settle($payment, 'SIM-' . Str::upper(Str::random(10)), $payment->amount, ['simulated' => true]);

        return $this->toResult($payment);
    }

    private function toResult(TripPayment $payment): RedirectResponse
    {
        return redirect()->to(URL::temporarySignedRoute('trip-board.pay.result', now()->addHours(2), ['reference' => $payment->reference]));
    }
}
