<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\SiteSetting;
use App\Services\Booking\BookingLifecycleService;

/**
 * The payment methods the checkout offers right now. One source for the checkout page
 * and for the hotel page's "What payment methods are supported?" answer.
 */
class CheckoutPaymentMethods
{
    /** @return array<string, array{label: string, hint: string}> */
    public static function enabled(): array
    {
        $methods = [
            'sslcommerz' => ['label' => 'Card / Net Banking / Mobile Wallet', 'hint' => 'Visa, Mastercard, Amex, bKash, Nagad, Rocket — secured by SSLCommerz'],
        ];

        if (app(BkashPaymentService::class)->isConfigured() || BookingLifecycleService::simulationAllowed()) {
            $methods['bkash'] = ['label' => 'bKash', 'hint' => 'Pay from your bKash wallet'];
        }

        if ((string) SiteSetting::get('allow_pay_at_hotel', '1') !== '0') {
            $methods['pay_at_hotel'] = ['label' => 'Pay at hotel', 'hint' => 'No payment now. Pay the full amount at check-in.'];
        }

        return $methods;
    }

    /** @return list<string> */
    public static function labels(): array
    {
        return array_values(array_map(fn ($m) => $m['label'], self::enabled()));
    }
}
