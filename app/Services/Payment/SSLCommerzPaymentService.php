<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\PaymentGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * SSLCommerz hosted checkout.
 *
 * Credentials come from the admin "Payment Gateways" vault (encrypted at rest)
 * or from SSLCZ_* environment variables. There are no credentials in source.
 */
class SSLCommerzPaymentService
{
    private string $storeId;
    private string $storePassword;
    private bool $isSandbox;
    private bool $isActive;
    private string $baseUrl;

    public function __construct()
    {
        $gateway = null;
        try {
            $gateway = PaymentGateway::where('gateway_code', 'sslcommerz')->first();
        } catch (\Throwable $e) {
            Log::warning('SSLCommerz gateway config unavailable: ' . $e->getMessage());
        }

        $dbStoreId  = PaymentGateway::realCredential($gateway?->merchant_id);
        $dbPassword = PaymentGateway::realCredential($gateway?->credential('api_secret'));
        $fromVault  = $dbStoreId !== '' && $dbPassword !== '';

        // Vault credentials win when present; otherwise the SSLCZ_* environment values are used.
        $this->isActive      = $fromVault ? (bool) $gateway->is_active : true;
        $this->isSandbox     = $fromVault ? (bool) $gateway->is_sandbox : (bool) config('services.sslcommerz.is_sandbox', true);
        $this->storeId       = $fromVault ? $dbStoreId : (string) config('services.sslcommerz.store_id', '');
        $this->storePassword = $fromVault ? $dbPassword : (string) config('services.sslcommerz.store_password', '');

        $this->baseUrl = $this->isSandbox
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com';
    }

    public function isConfigured(): bool
    {
        return $this->isActive && $this->storeId !== '' && $this->storePassword !== '';
    }

    /**
     * SSLCommerz wants a unique tran_id per attempt, and guests may retry a failed
     * payment, so each attempt gets its own suffix on top of the booking reference.
     */
    public static function makeTranId(Booking $booking): string
    {
        return $booking->booking_reference . '_' . Str::upper(Str::random(6));
    }

    public static function referenceFromTranId(string $tranId): string
    {
        return Str::before($tranId, '_');
    }

    /**
     * Open a hosted payment session.
     *
     * @return array{status:string,redirectUrl?:string,message?:string}
     */
    public function initiatePayment(Booking $booking, string $successUrl, string $failUrl, string $cancelUrl): array
    {
        if (!$this->isConfigured()) {
            return ['status' => 'unconfigured', 'message' => 'SSLCommerz is not configured.'];
        }

        $amount = (float) ($booking->total_price ?? $booking->total_amount ?? 0);
        if ($amount <= 0) {
            return ['status' => 'error', 'message' => 'Invalid payable amount.'];
        }

        $postData = [
            'store_id'         => $this->storeId,
            'store_passwd'     => $this->storePassword,
            'total_amount'     => number_format($amount, 2, '.', ''),
            'currency'         => 'BDT',
            'tran_id'          => self::makeTranId($booking),
            'success_url'      => $successUrl,
            'fail_url'         => $failUrl,
            'cancel_url'       => $cancelUrl,
            'ipn_url'          => route('payment.ssl.ipn'),
            'value_a'          => $booking->booking_reference,
            'cus_name'         => $booking->guest_name ?: 'Guest',
            'cus_email'        => $booking->guest_email ?: 'guest@example.com',
            'cus_add1'         => $booking->property?->city ?? 'Dhaka',
            'cus_city'         => $booking->property?->city ?? 'Dhaka',
            'cus_country'      => 'Bangladesh',
            'cus_phone'        => $booking->guest_phone ?: '01700000000',
            'shipping_method'  => 'NO',
            'num_of_item'      => 1,
            'product_name'     => Str::limit('Hotel Booking - ' . ($booking->property?->name ?? 'Prime Booking'), 250, ''),
            'product_category' => 'Travel',
            'product_profile'  => 'travel-vertical',
            'hotel_name'       => Str::limit((string) ($booking->property?->name ?? 'Hotel'), 100, ''),
            'length_of_stay'   => max(1, (int) $booking->nights) . ' nights',
            'check_in_time'    => optional($booking->check_in)->format('Y-m-d') ?: '',
            'hotel_city'       => $booking->property?->city ?? 'Dhaka',
        ];

        return $this->openSession($postData);
    }

    /**
     * Open a hosted payment session for something that is not a hotel booking (Trip Board).
     *
     * @param  array{reference:string, amount:float, name:?string, email:?string, phone:?string, description:string}  $charge
     * @return array{status:string,redirectUrl?:string,message?:string}
     */
    public function initiateCharge(array $charge, string $successUrl, string $failUrl, string $cancelUrl, string $ipnUrl): array
    {
        if (!$this->isConfigured()) {
            return ['status' => 'unconfigured', 'message' => 'SSLCommerz is not configured.'];
        }
        if ($charge['amount'] <= 0) {
            return ['status' => 'error', 'message' => 'Invalid payable amount.'];
        }

        return $this->openSession([
            'store_id'         => $this->storeId,
            'store_passwd'     => $this->storePassword,
            'total_amount'     => number_format($charge['amount'], 2, '.', ''),
            'currency'         => 'BDT',
            'tran_id'          => $charge['reference'] . '_' . Str::upper(Str::random(6)),
            'success_url'      => $successUrl,
            'fail_url'         => $failUrl,
            'cancel_url'       => $cancelUrl,
            'ipn_url'          => $ipnUrl,
            'value_a'          => $charge['reference'],
            'cus_name'         => $charge['name'] ?: 'Guest',
            'cus_email'        => $charge['email'] ?: 'guest@example.com',
            'cus_add1'         => 'Dhaka',
            'cus_city'         => 'Dhaka',
            'cus_country'      => 'Bangladesh',
            'cus_phone'        => $charge['phone'] ?: '01700000000',
            'shipping_method'  => 'NO',
            'num_of_item'      => 1,
            'product_name'     => Str::limit($charge['description'], 250, ''),
            'product_category' => 'Travel',
            'product_profile'  => 'general',
        ]);
    }

    /** @return array{status:string,redirectUrl?:string,message?:string} */
    private function openSession(array $postData): array
    {
        try {
            $response = Http::asForm()->timeout(15)->post("{$this->baseUrl}/gwprocess/v4/api.php", $postData);
            $data = $response->json() ?: [];

            if ($response->successful()
                && in_array(strtoupper((string) ($data['status'] ?? '')), ['SUCCESS', 'SUCCESSFUL'], true)
                && !empty($data['GatewayPageURL'])) {
                return ['status' => 'success', 'redirectUrl' => $data['GatewayPageURL']];
            }

            Log::error('SSLCommerz session init failed', ['http' => $response->status(), 'reason' => $data['failedreason'] ?? null]);
            return ['status' => 'error', 'message' => (string) ($data['failedreason'] ?? 'Could not start the payment session.')];
        } catch (\Throwable $e) {
            Log::error('SSLCommerz session init exception: ' . $e->getMessage());
            return ['status' => 'error', 'message' => 'Payment gateway is unreachable right now.'];
        }
    }

    /**
     * Ask SSLCommerz whether a val_id is a real, successful payment.
     *
     * @return array|null The validation payload (status, tran_id, amount, currency_type, bank_tran_id ...) or null.
     */
    public function fetchValidation(string $valId): ?array
    {
        if ($valId === '' || !$this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::timeout(15)->get("{$this->baseUrl}/validator/api/validationserverAPI.php", [
                'val_id'       => $valId,
                'store_id'     => $this->storeId,
                'store_passwd' => $this->storePassword,
                'format'       => 'json',
            ]);

            $data = $response->json();
            if ($response->successful() && is_array($data)
                && in_array($data['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
                return $data;
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('SSLCommerz validation exception: ' . $e->getMessage());
            return null;
        }
    }

    /** Backwards-compatible boolean check: valid payment for (roughly) the expected BDT amount. */
    public function validatePayment(string $valId, float $amount, string $currency = 'BDT'): bool
    {
        $data = $this->fetchValidation($valId);
        if (!$data) {
            return false;
        }

        if ($amount > 0 && abs((float) ($data['amount'] ?? 0) - $amount) > 1.0) {
            Log::error("SSLCommerz amount mismatch: expected {$amount}, received " . ($data['amount'] ?? 'n/a'));
            return false;
        }

        return true;
    }

    /**
     * Ask SSLCommerz to return money to the payer (Refund API, "Initiate the Refund").
     *
     * Only an explicit `status = success` counts as sent. `processing` means the gateway
     * already holds a refund for this payment. Anything else is a refusal and no money moved.
     *
     * @return array{ok:bool,state:string,reference:?string,message:string}
     */
    public function refund(string $bankTranId, float $amount, string $remarks, string $refundTransId): array
    {
        if ($bankTranId === '' || $amount <= 0 || ! $this->isConfigured()) {
            return ['ok' => false, 'state' => 'not_sent', 'reference' => null, 'message' => 'The SSLCommerz gateway is not configured, or this payment has no bank transaction id.'];
        }

        try {
            $response = Http::timeout(30)->get("{$this->baseUrl}/validator/api/merchantTransIDvalidationAPI.php", [
                'bank_tran_id'    => $bankTranId,
                'refund_trans_id' => mb_substr($refundTransId, 0, 30),
                'store_id'        => $this->storeId,
                'store_passwd'    => $this->storePassword,
                'refund_amount'   => number_format($amount, 2, '.', ''),
                'refund_remarks'  => mb_substr($remarks, 0, 255),
                'format'          => 'json',
            ]);

            $data = $response->json();
            if (! $response->successful() || ! is_array($data)) {
                return ['ok' => false, 'state' => 'unknown', 'reference' => null, 'message' => 'SSLCommerz did not give a readable answer (HTTP ' . $response->status() . '). Check the merchant panel before trying again.'];
            }

            $connect = (string) ($data['APIConnect'] ?? '');
            $status  = strtolower((string) ($data['status'] ?? ''));
            $ref     = (string) ($data['refund_ref_id'] ?? '');
            $reason  = trim((string) ($data['errorReason'] ?? ''));

            if ($connect === 'DONE' && $status === 'success' && $ref !== '') {
                return ['ok' => true, 'state' => 'success', 'reference' => $ref, 'message' => 'Refund sent through SSLCommerz.'];
            }

            if ($connect === 'DONE' && $status === 'processing') {
                return ['ok' => false, 'state' => 'processing', 'reference' => $ref ?: null, 'message' => 'SSLCommerz already has a refund in progress for this payment.' . ($reason !== '' ? " ({$reason})" : '')];
            }

            return ['ok' => false, 'state' => 'refused', 'reference' => null, 'message' => 'SSLCommerz refused the refund: ' . ($reason !== '' ? $reason : ($connect !== 'DONE' ? "connection {$connect}" : 'no reason given')) . '.'];
        } catch (\Throwable $e) {
            Log::error('SSLCommerz refund exception: ' . $e->getMessage());

            return ['ok' => false, 'state' => 'unknown', 'reference' => null, 'message' => 'SSLCommerz could not be reached. Check the merchant panel before trying again: the refund may or may not have been sent.'];
        }
    }

    /**
     * Verify the verify_sign hash SSLCommerz attaches to its POST callbacks,
     * proving the request body was produced with our store password.
     */
    public function verifyCallbackHash(array $post): bool
    {
        if ($this->storePassword === '' || empty($post['verify_sign']) || empty($post['verify_key'])) {
            return false;
        }

        $signed = [];
        foreach (explode(',', (string) $post['verify_key']) as $key) {
            if ($key !== '' && array_key_exists($key, $post)) {
                $signed[$key] = (string) $post[$key];
            }
        }
        $signed['store_passwd'] = md5($this->storePassword);
        ksort($signed);

        $pairs = [];
        foreach ($signed as $key => $value) {
            $pairs[] = $key . '=' . $value;
        }

        return hash_equals(md5(implode('&', $pairs)), (string) $post['verify_sign']);
    }
}
