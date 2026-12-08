<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dynamic Content, Promos, Packages, Deals & Coupons REST API v1 Routes
| Endpoint: /api/v1/promotions, /api/v1/packages, /api/v1/deals, /api/v1/coupons/validate ...
|--------------------------------------------------------------------------
*/

Route::get('/promotions', function () {
    return response()->json(['success' => true, 'data' => \App\Models\Promotion::active()->ordered()->get()]);
});

Route::get('/destinations', function () {
    return response()->json(['success' => true, 'data' => \App\Models\FeaturedDestination::active()->get()]);
});

Route::get('/packages', function () {
    return response()->json(['success' => true, 'data' => \App\Models\TourPackage::active()->ordered()->get()]);
});

Route::get('/deals', function () {
    return response()->json(['success' => true, 'data' => \App\Models\Deal::active()->ordered()->get()]);
});

Route::get('/transfers', function () {
    return response()->json(['success' => true, 'data' => \App\Models\AirportTransfer::active()->get()]);
});

// Coupon Validation REST API for Checkout
Route::post('/coupons/validate', function (\Illuminate\Http\Request $request, \App\Services\CouponService $coupons) {
    $request->validate([
        'code'        => 'required|string|max:50',
        'amount'      => 'nullable|numeric|min:0',
        'property_id' => 'nullable|integer',
    ]);

    // The checkout's own rules: hotel scope, expiry, total and per-customer limits, discount cap.
    $check = $coupons->validateCoupon(
        (string) $request->code,
        (float) ($request->amount ?? 0),
        $request->filled('property_id') ? (int) $request->property_id : null,
        auth('sanctum')->id() ?? auth()->id()
    );

    if (!$check['valid']) {
        $known = \App\Models\Coupon::where('code', strtoupper(trim((string) $request->code)))->where('status', 'active')->exists();

        return response()->json(['success' => false, 'message' => $check['message']], $known ? 400 : 404);
    }

    return response()->json([
        'success' => true,
        'message' => 'Coupon code applied successfully!',
        'data'    => [
            'code'                => $check['code'],
            'type'                => $check['type'],
            'amount'              => (float) $check['rate'],
            'discount_calculated' => (float) $check['discount'],
        ]
    ]);
})->middleware('throttle:15,1,api-content-post');
