<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile App & Web RESTful API v1 Master Router
| Base URL: /api/v1/...
| Architecture: Enterprise Modular Route Structure
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Payment Gateway Webhook / IPN Listener Callback (only gateways we can verify server-to-server)
    Route::match(['get', 'post'], '/payment/callback/{gateway}', [\App\Http\Controllers\Api\PaymentCallbackController::class, 'handleCallback'])
        ->whereIn('gateway', ['sslcommerz', 'bkash'])
        ->middleware('throttle:60,1,api-payment-callback');

    // ── Modular API v1 Route Files ──────────────────────────────────────
    require __DIR__ . '/api/v1/auth.php';
    require __DIR__ . '/api/v1/properties.php';
    require __DIR__ . '/api/v1/bookings.php';
    require __DIR__ . '/api/v1/inquiries.php';
    require __DIR__ . '/api/v1/content.php';
    require __DIR__ . '/api/v1/accounts.php';
    require __DIR__ . '/api/v1/pms.php';

});
