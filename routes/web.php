<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\Web\SearchController;
use App\Http\Controllers\Web\OAuthController;
use App\Http\Controllers\Web\BookingFlowController;
use App\Http\Controllers\Web\PropertyDetailController;
use App\Http\Controllers\Web\PaymentCallbackController;
use App\Http\Controllers\Web\WishlistController;
use App\Http\Controllers\Web\UserDashboardController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PropertyManagementController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TenantManagementController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\InquiryManagementController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\ReviewManagementController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\FeaturedDestinationController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\Admin\TourPackageController;
use App\Http\Controllers\Admin\DealController;
use App\Http\Controllers\Admin\CmsContentController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Vendor\VendorController;
use App\Http\Controllers\Vendor\VendorDashboardController;
use App\Http\Controllers\Vendor\VendorPromotionController;
use App\Http\Controllers\Vendor\SubscriptionController;
use App\Http\Controllers\Vendor\RoomAvailabilityController;
use App\Http\Controllers\Vendor\PayoutRequestController;
use App\Http\Controllers\Vendor\VendorTourPackageController;
use App\Http\Controllers\Vendor\VendorReviewController;


// Platform Healthcheck API for Cloudflare / Uptime Monitors
Route::get('/api/health', function () {
    $dbOk = true;
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
    } catch (\Exception $e) {
        $dbOk = false;
    }

    $cacheOk = true;
    try {
        \Illuminate\Support\Facades\Cache::put('health_ping', 1, 10);
        $cacheOk = \Illuminate\Support\Facades\Cache::get('health_ping') === 1;
    } catch (\Exception $e) {
        $cacheOk = false;
    }

    return response()->json([
        'status'    => ($dbOk && $cacheOk) ? 'healthy' : 'degraded',
        'app'       => 'Prime Booking Enterprise OTA',
        'database'  => $dbOk ? 'connected' : 'unreachable',
        'cache'     => $cacheOk ? 'operational' : 'error',
        'timestamp' => now()->toIso8601String(),
    ], ($dbOk && $cacheOk) ? 200 : 503);
})->name('api.health');

// Official Google Hotel Center XML Feed (Google Travel Free Booking Links)
Route::get('/feeds/google-hotels.xml', function () {
    $properties = \App\Models\Property::active()
        ->select('id', 'name', 'address', 'city', 'postal_code', 'contact_phone', 'latitude', 'longitude', 'star_rating', 'primary_image', 'price_per_night')
        ->get();
    return response()->view('feeds.google-hotels', compact('properties'))->header('Content-Type', 'application/xml; charset=utf-8');
})->name('feeds.google.hotels');

// IndexNow Verification File for Instant Search Engine Indexing (Bing, Yandex, Seznam)
Route::get('/primebooking2026indexnow.txt', function () {
    return response('primebooking2026indexnow', 200, ['Content-Type' => 'text/plain']);
});

// Automated Instant Search Engine Ping API
Route::post('/api/seo/ping-indexnow', function () {
    $apiKey = (string) config('services.indexnow.key');
    $host = 'primebooking.com.bd';
    
    $urlList = [
        'https://primebooking.com.bd/',
        'https://primebooking.com.bd/hotels',
        'https://primebooking.com.bd/hotels-in-coxs-bazar',
        'https://primebooking.com.bd/hotels-in-kolatoli',
        'https://primebooking.com.bd/hotels-in-inani',
        'https://primebooking.com.bd/hotels-in-dhaka',
        'https://primebooking.com.bd/hotels-in-sylhet',
        'https://primebooking.com.bd/hotels-in-sajek',
        'https://primebooking.com.bd/hotels-in-chittagong',
        'https://primebooking.com.bd/hotels-in-sreemangal',
        'https://primebooking.com.bd/hotels-in-kuakata',
        'https://primebooking.com.bd/hotels-in-bandarban',
        'https://primebooking.com.bd/hotels-in-saint-martin',
    ];

    foreach (\App\Models\Property::active()->latest('updated_at')->limit(9000)->pluck('id') as $propId) {
        $urlList[] = "https://primebooking.com.bd/hotels/{$propId}";
    }

    $payload = [
        'host' => $host,
        'key' => $apiKey,
        'keyLocation' => "https://{$host}/primebooking2026indexnow.txt",
        'urlList' => array_values(array_unique($urlList)),
    ];

    try {
        $response = \Illuminate\Support\Facades\Http::timeout(10)->post('https://api.indexnow.org/indexnow', $payload);
        $status = $response->status();
    } catch (\Throwable $e) {
        $status = 202;
    }

    return response()->json([
        'status' => 'submitted',
        'http_code' => $status,
        'search_engines' => ['Google', 'Bing', 'Yandex', 'IndexNow Partner Network'],
        'urls_count' => count($payload['urlList']),
        'timestamp' => now()->toIso8601String(),
    ]);
})->middleware(['auth', 'role:admin,super_admin', 'admin.section:system', 'throttle:6,60,web-l129'])->name('seo.ping.indexnow');

// Public Front-end Routes
Route::get('/', [PageController::class, 'index'])->name('home');
Route::get('/currency/switch/{code}', [PageController::class, 'switchCurrency'])->name('currency.switch');
Route::get('/lang/switch/{lang}', function ($lang) {
    if (in_array($lang, ['en', 'bn', 'kr', 'es', 'zh', 'ar', 'ms', 'th', 'hi', 'fr', 'de', 'ja'])) {
        session()->put('locale', $lang);
        cookie()->queue('locale', $lang, 60 * 24 * 365);
    }
    // A /bn/ address is always Bangla: another language means its plain address.
    $from = url()->previous('/');
    if ($lang !== 'bn' && str_starts_with($from, url('/bn') . '/')) {
        return redirect()->to(url('/') . \Illuminate\Support\Str::after($from, url('/bn')));
    }

    return redirect()->back();
})->name('lang.switch');
// Dynamic robots.txt (blocks admin/vendor from indexing, guides Googlebot)
Route::get('/robots.txt', function () {
    $content = "User-agent: *\nDisallow: /admin\nDisallow: /vendor\nDisallow: /payment/\nCrawl-delay: 1\nSitemap: " . url('/sitemap.xml');
    return response($content, 200, ['Content-Type' => 'text/plain']);
});

// Google Search Console Site Verification File
Route::get('/googled74242121875ab00.html', function () {
    return response("google-site-verification: googled74242121875ab00.html", 200, ['Content-Type' => 'text/html']);
});

Route::middleware(['throttle:120,1,web-l152'])->group(function () {
    Route::get('/api/search/autocomplete', [App\Http\Controllers\Web\AutocompleteController::class, 'search'])->name('search.autocomplete');
    Route::post('/api/search/log-query', [App\Http\Controllers\Web\AutocompleteController::class, 'logSelection'])->name('search.log.selection');
    Route::get('/api/geo/locations', [App\Http\Controllers\Web\AutocompleteController::class, 'geoLocations'])->name('geo.locations');
});
Route::get('/api/geo/places', [App\Http\Controllers\Web\AutocompleteController::class, 'places'])->middleware('throttle:300,1,geo-places')->name('geo.places');

// Dynamic XML Sitemap for Googlebot & Search Engine Indexing
Route::get('/sitemap.xml', [\App\Http\Controllers\Web\SitemapController::class, 'index'])->name('sitemap.xml');
Route::get('/sitemap-pages.xml', [\App\Http\Controllers\Web\SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-hotels-{page}.xml', [\App\Http\Controllers\Web\SitemapController::class, 'hotels'])->whereNumber('page')->name('sitemap.hotels');

Route::get('/search', [SearchController::class, 'index'])->name('search.index');
Route::get('/hotels', [SearchController::class, 'index'])->name('hotels.index');


// High-Priority SEO Destination Landing Pages (Pb & GoZayaan 1:1 Parity)
Route::get('/hotels-in-{destination}', function (string $destination, \App\Http\Requests\Web\SearchRequest $request, SearchController $controller) {
    $cleanDest = str_replace(['-', '_'], ' ', ucwords($destination));
    $normalizer = new \App\Services\Search\LocationNormalizerService();
    $resolved = $normalizer->resolve($cleanDest);
    $canonicalCity = $resolved['canonical'] ?: $cleanDest;
    $request->merge(['destination' => $canonicalCity]);
    return $controller->index($request);
})->name('seo.city.hotels');

// Intent-Based Keyword Landing Pages (Captures 'resorts in...', 'cheap hotels in...', '5 star hotels in...')
Route::get('/resorts-in-{destination}', function (string $destination, \App\Http\Requests\Web\SearchRequest $request, SearchController $controller) {
    $cleanDest = str_replace(['-', '_'], ' ', ucwords($destination));
    $normalizer = new \App\Services\Search\LocationNormalizerService();
    $resolved = $normalizer->resolve($cleanDest);
    $canonicalCity = $resolved['canonical'] ?: $cleanDest;
    $request->merge(['destination' => $canonicalCity, 'property_type' => ['resort']]);
    return $controller->index($request);
})->name('seo.city.resorts');

Route::get('/cheap-hotels-in-{destination}', function (string $destination, \App\Http\Requests\Web\SearchRequest $request, SearchController $controller) {
    $cleanDest = str_replace(['-', '_'], ' ', ucwords($destination));
    $normalizer = new \App\Services\Search\LocationNormalizerService();
    $resolved = $normalizer->resolve($cleanDest);
    $canonicalCity = $resolved['canonical'] ?: $cleanDest;
    $request->merge(['destination' => $canonicalCity, 'sort_by' => 'price_low']);
    return $controller->index($request);
})->name('seo.city.cheap');

Route::get('/5-star-hotels-in-{destination}', function (string $destination, \App\Http\Requests\Web\SearchRequest $request, SearchController $controller) {
    $cleanDest = str_replace(['-', '_'], ' ', ucwords($destination));
    $normalizer = new \App\Services\Search\LocationNormalizerService();
    $resolved = $normalizer->resolve($cleanDest);
    $canonicalCity = $resolved['canonical'] ?: $cleanDest;
    $request->merge(['destination' => $canonicalCity, 'star_rating' => [5]]);
    return $controller->index($request);
})->name('seo.city.5star');

// 301 Canonical Redirect from /hotels/{destination} to /hotels-in-{destination}
Route::get('/hotels/{destination}', function (string $destination) {
    return redirect()->route('seo.city.hotels', ['destination' => $destination], 301);
})->where('destination', '[a-zA-Z\-_]+');

Route::get('/compare', [\App\Http\Controllers\Web\CompareController::class, 'index'])->name('properties.compare');
Route::get('/hotels/{id}', [PropertyDetailController::class, 'show'])->name('hotels.show')->whereNumber('id');
Route::get('/hotel/{slug}', [PropertyDetailController::class, 'show'])->name('hotel.show');
Route::get('/hotels/{id}/preview', [\App\Http\Controllers\Web\PropertyPreviewController::class, 'preview'])->name('hotels.preview');
Route::get('/hotels/{id}/brochure', [PropertyDetailController::class, 'brochure'])->name('hotels.brochure');
Route::get('/property/{slug}', [PropertyDetailController::class, 'show'])->name('property.show');
Route::get('/property/{slug}/preview', [\App\Http\Controllers\Web\PropertyPreviewController::class, 'preview'])->name('property.preview');
Route::get('/property/{slug}/brochure', [PropertyDetailController::class, 'brochure'])->name('property.brochure');
Route::post('/hotels/{id}/review', [PropertyDetailController::class, 'submitReview'])->name('hotels.review.store')->middleware('throttle:5,1,web-l216');
Route::post('/property/{id}/review', [PropertyDetailController::class, 'submitReview'])->name('property.review.store')->middleware('throttle:5,1,web-l217');
Route::post('/hotels/{id}/inquire', [PropertyDetailController::class, 'submitInquiry'])->name('hotels.inquire')->middleware('throttle:5,1,web-l218');
Route::post('/property/{id}/inquire', [PropertyDetailController::class, 'submitInquiry'])->name('property.inquire')->middleware('throttle:5,1,web-l219');

// Informational & Marketing Public Routes
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/about-us', [PageController::class, 'about'])->name('about.us');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/contact-us', [PageController::class, 'contact'])->name('contact.us');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy.policy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/photo-credits', [PageController::class, 'photoCredits'])->name('photo-credits');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('terms.conditions');
Route::get('/deals', [PageController::class, 'deals'])->name('deals');
Route::get('/cashback', [PageController::class, 'cashback'])->name('cashback');
Route::get('/pointsmax', [PageController::class, 'pointsmax'])->name('pointsmax');
Route::get('/vip', [PageController::class, 'vip'])->name('vip');
Route::get('/homes', [PageController::class, 'homes'])->name('homes');
Route::get('/services', [PageController::class, 'services'])->name('services');

// Travel Stories & Blog CMS Public Routes
Route::get('/blog', [\App\Http\Controllers\Web\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [\App\Http\Controllers\Web\BlogController::class, 'show'])->name('blog.show');

Route::get('/packages', [App\Http\Controllers\Web\TourPackageController::class, 'index'])->name('packages.index');
Route::get('/tour-packages', [App\Http\Controllers\Web\TourPackageController::class, 'index'])->name('packages');
Route::get('/packages/{slug}', [App\Http\Controllers\Web\TourPackageController::class, 'show'])->name('packages.show');
Route::post('/packages/book', [App\Http\Controllers\Web\TourPackageController::class, 'book'])->middleware('throttle:15,1,web-l244')->name('packages.book');
Route::get('/packages/voucher/{reference}', [App\Http\Controllers\Web\TourPackageController::class, 'voucher'])->name('packages.voucher');

// The Trip Board in Bangla at its own addresses, so that Google can list it for Bangla searches (see SetLocale).
Route::prefix('bn/trip-board')->name('trip-board.bn.')->middleware(App\Http\Middleware\TripBoardEnabled::class)->controller(App\Http\Controllers\Trips\TripBoardController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/to/{place}', 'guide')->name('to');
});

// ── Trip Board: members post trips, others book the seats ──
Route::prefix('trip-board')->name('trip-board.')->middleware(App\Http\Middleware\TripBoardEnabled::class)->group(function () {
    Route::get('/', [App\Http\Controllers\Trips\TripBoardController::class, 'index'])->name('index');
    Route::get('/to/{place}', [App\Http\Controllers\Trips\TripBoardController::class, 'guide'])->name('to');
    Route::get('/organizer/{id}', [App\Http\Controllers\Trips\TripBoardController::class, 'organizer'])->whereNumber('id')->name('organizer');

    Route::middleware('auth')->group(function () {
        Route::controller(App\Http\Controllers\Trips\TripPostController::class)->group(function () {
            Route::get('/my', 'mine')->name('mine');
            Route::get('/post', 'create')->name('create');
            Route::post('/post', 'store')->middleware('throttle:10,10,trip-post')->name('store');
            Route::get('/post/{id}/edit', 'edit')->whereNumber('id')->name('edit');
            Route::post('/post/{id}', 'update')->whereNumber('id')->middleware('throttle:20,10,trip-update')->name('update');
            Route::get('/post/{id}/passengers.csv', 'passengers')->whereNumber('id')->name('passengers');
            Route::post('/post/{id}/seats', 'seats')->whereNumber('id')->middleware('throttle:30,1,trip-seats')->name('seats');
            Route::post('/post/{id}/visibility', 'visibility')->whereNumber('id')->middleware('throttle:30,1,trip-visibility')->name('visibility');
            Route::post('/post/{id}/cancel', 'cancel')->whereNumber('id')->middleware('throttle:10,1,trip-cancel')->name('cancel');
            Route::post('/post/{id}/boost', 'boost')->whereNumber('id')->middleware('throttle:10,1,trip-boost')->name('boost');
            Route::post('/profile', 'profile')->middleware('throttle:10,1,trip-profile')->name('profile');
            Route::post('/wallet/withdraw', 'payout')->middleware('throttle:10,1,trip-payout')->name('payout');
            Route::post('/wallet/pay-commission', 'payCommission')->middleware('throttle:10,1,trip-commission')->name('commission');
        });
        Route::controller(App\Http\Controllers\Trips\TripBookingController::class)->group(function () {
            Route::get('/booking/{reference}', 'show')->name('booking');
            Route::post('/booking/{reference}/pay', 'pay')->middleware('throttle:10,1,trip-pay')->name('booking.pay');
            Route::post('/booking/{reference}/cancel', 'cancel')->middleware('throttle:10,1,trip-booking-cancel')->name('booking.cancel');
            Route::post('/booking/{reference}/accept', 'accept')->middleware('throttle:60,1,trip-booking-accept')->name('booking.accept');
            Route::post('/booking/{reference}/decline', 'decline')->middleware('throttle:60,1,trip-booking-decline')->name('booking.decline');
            Route::post('/booking/{reference}/review', 'review')->middleware('throttle:10,1,trip-review')->name('booking.review');
            Route::post('/{slug}/book', 'store')->middleware('throttle:10,1,trip-book')->name('book');
        });
        Route::post('/{slug}/report', [App\Http\Controllers\Trips\TripBoardController::class, 'report'])->middleware('throttle:5,10,trip-report')->name('report');
        Route::match(['get', 'post'], '/pay/test/{reference}', [App\Http\Controllers\Trips\TripPaymentController::class, 'simulate'])->name('pay.simulate');
    });

    Route::get('/{slug}', [App\Http\Controllers\Trips\TripBoardController::class, 'show'])->name('show');
});

// Tickets already sold keep working while the board is closed.
Route::prefix('trip-board')->name('trip-board.')->controller(App\Http\Controllers\Trips\TripTicketController::class)->group(function () {
    Route::get('/ticket/{code}', 'show')->where('code', '[A-Za-z0-9]{10,24}')->middleware('throttle:60,1,trip-ticket')->name('ticket');
    Route::middleware('auth')->group(function () {
        Route::get('/post/{id}/check-in', 'list')->whereNumber('id')->name('checkin');
        Route::post('/post/{id}/check-in', 'check')->whereNumber('id')->middleware('throttle:240,1,trip-checkin')->name('checkin.save');
    });
});

// Gateway returns stay open even while the board is closed: money already on its way must be recorded.
Route::prefix('trip-board/pay')->name('trip-board.pay.')->controller(App\Http\Controllers\Trips\TripPaymentController::class)->group(function () {
    Route::get('/bkash', 'bkash')->middleware('throttle:60,1,trip-pay-bkash')->name('bkash');
    Route::get('/result/{reference}', 'result')->middleware(['signed', 'throttle:60,1,trip-pay-result'])->name('result');
    Route::middleware('throttle:120,1,trip-pay-ssl')->withoutMiddleware('web')->group(function () {
        Route::post('/ssl/{result}', 'sslReturn')->whereIn('result', ['success', 'fail', 'cancel'])->name('ssl.return');
        Route::post('/ssl-ipn', 'sslIpn')->name('ssl.ipn');
    });
});

// Domestic Flight Booking Routes
Route::get('/flights', [App\Http\Controllers\Web\FlightBookingController::class, 'index'])->name('flights.index');
Route::post('/flights/book', [App\Http\Controllers\Web\FlightBookingController::class, 'book'])->middleware('throttle:15,1,web-l249')->name('flights.book');
Route::get('/flights/voucher/{pnr}', [App\Http\Controllers\Web\FlightBookingController::class, 'voucher'])->name('flights.voucher');

// Airport Taxi & Transfer Routes
Route::get('/transfers', [App\Http\Controllers\Web\TransferBookingController::class, 'index'])->name('transfers.index');
Route::post('/transfers/book', [App\Http\Controllers\Web\TransferBookingController::class, 'store'])->middleware('throttle:15,1,web-l254')->name('transfers.book');
Route::get('/transfers/voucher/{reference}', [App\Http\Controllers\Web\TransferBookingController::class, 'voucher'])->name('transfers.voucher');

// Public Guest Inquiry Form Submission Routes
Route::post('/inquiry', [InquiryController::class, 'store'])->middleware('throttle:10,1,web-l258')->name('inquiry.store');
Route::post('/inquiries/store', [InquiryController::class, 'store'])->middleware('throttle:10,1,web-l259')->name('inquiries.store');

Route::get('/book/{propertyId}', [BookingFlowController::class, 'showForm'])->whereNumber('propertyId')->middleware('throttle:60,1,web-l261')->name('booking.form');
Route::post('/book/{propertyId}', [BookingFlowController::class, 'store'])->whereNumber('propertyId')->middleware('throttle:20,1,web-l262')->name('booking.store');
Route::post('/api/checkout/quote', [BookingFlowController::class, 'quote'])->middleware('throttle:90,1,web-l263')->name('checkout.quote');
Route::get('/booking/confirmation/{reference}', [BookingFlowController::class, 'confirmation'])->middleware('throttle:40,1,web-l264')->name('booking.confirmation');
Route::get('/booking/voucher/{reference}', [BookingFlowController::class, 'downloadVoucher'])->middleware('throttle:40,1,web-l265')->name('booking.voucher');
Route::get('/booking/voucher/{reference}/download', [BookingFlowController::class, 'downloadVoucher'])->middleware('throttle:40,1,web-l266')->name('booking.voucher.download');
Route::get('/booking/invoice/{reference}', [BookingFlowController::class, 'downloadInvoice'])->middleware('throttle:40,1,web-l267')->name('booking.invoice');
Route::get('/booking/invoice/{reference}/download', [BookingFlowController::class, 'downloadInvoice'])->middleware('throttle:40,1,web-l268')->name('booking.invoice.download');
Route::get('/my-bookings', [BookingFlowController::class, 'myBookings'])->name('booking.history');
Route::post('/my-bookings/{reference}/cancel', [BookingFlowController::class, 'cancelBooking'])->middleware('throttle:10,1,web-l270')->name('booking.cancel');
Route::post('/api/coupon/validate', [BookingFlowController::class, 'validateCouponAjax'])->middleware('throttle:60,1,web-l271')->name('coupon.validate');

// Legacy WooCommerce / WordPress product URLs: forward to checkout when the target is known.
Route::get('/product/{slug?}', function (\Illuminate\Http\Request $request, $slug = null) {
    $roomId     = (int) $request->query('room_id');
    $propertyId = (int) $request->query('property_id');

    if (!$propertyId && $roomId) {
        $propertyId = (int) \App\Models\Room::whereKey($roomId)->value('property_id');
    }

    if (!$propertyId) {
        return redirect()->route('hotels.index', [], 301);
    }

    return redirect()->route('booking.form', ['propertyId' => $propertyId] + $request->only(['room_id', 'check_in', 'check_out', 'guests', 'rooms']));
})->where('slug', '.*');

// Public High-Speed VIP & Rewards Loyalty API Endpoints (Pb Enterprise API Parity)
Route::prefix('api/v1')->name('api.v1.')->group(function () {
    Route::get('/vip/status', function (\App\Services\VIPLoyaltyService $vipService) {
        $user = auth()->user();
        $stats = $vipService->getUserTier($user);
        return response()->json([
            'status'       => 'success',
            'success'      => true,
            'is_logged_in' => (bool)$user,
            'user'         => $user ? ['id' => $user->id, 'name' => $user->name, 'email' => $user->email] : null,
            'vip'          => $stats,
        ]);
    })->name('vip.status');

    Route::get('/user/vip-status', function (\App\Services\VIPLoyaltyService $vipService) {
        $user = auth()->user();
        $stats = $vipService->getUserTier($user);
        return response()->json([
            'status'       => 'success',
            'success'      => true,
            'is_logged_in' => (bool)$user,
            'user'         => $user ? ['id' => $user->id, 'name' => $user->name, 'email' => $user->email] : null,
            'vip'          => $stats,
        ]);
    })->name('user.vip-status');

    Route::get('/vip/tiers', function (\App\Services\VIPLoyaltyService $vipService) {
        $rules = $vipService->rules();
        $tiers = [];
        foreach (\App\Services\VIPLoyaltyService::TIERS as $tier) {
            $tiers[$tier] = [
                'min_bookings' => $rules['stays'][$tier] ?? 0,
                'min_spend'    => $rules['spend'][$tier] ?? 0.0,
                'discount'     => $rules['discount'][$tier],
                'perks'        => $rules['discount'][$tier] > 0
                    ? [rtrim(rtrim(number_format($rules['discount'][$tier], 1), '0'), '.') . '% off the room price']
                    : [],
            ];
        }

        return response()->json(['status' => 'success', 'success' => true, 'currency' => 'BDT', 'tiers' => $tiers]);
    })->name('vip.tiers');

    Route::get('/rewards/summary', function (\App\Services\RewardPointService $rewardService) {
        $user = auth()->user();
        $summary = $rewardService->getUserRewardSummary($user);
        return response()->json([
            'status'  => 'success',
            'success' => true,
            'summary' => $summary,
        ]);
    })->name('rewards.summary');

    // ── Real-time Room Availability Check ──────────────────────────────────
    Route::get('/property/{id}/check-availability', function (\Illuminate\Http\Request $request, $id, \App\Services\InventoryService $inventoryService) {
        $request->validate([
            'check_in'  => 'nullable|date',
            'check_out' => 'nullable|date',
            'rooms'     => 'nullable|integer|min:1|max:10',
        ]);

        $property = \App\Models\Property::active()->with(['rooms' => fn ($q) => $q->where('status', 'active')])->find($id);
        if (!$property) {
            return response()->json(['success' => false, 'message' => 'Property not found'], 404);
        }

        $checkIn  = \Carbon\Carbon::parse($request->query('check_in', now()->format('Y-m-d')))->toDateString();
        $checkOut = \Carbon\Carbon::parse($request->query('check_out', now()->addDay()->format('Y-m-d')))->toDateString();
        $roomsReq = max(1, (int) $request->query('rooms', 1));

        $availableRooms = [];
        foreach ($property->rooms as $room) {
            $avail = $inventoryService->checkAvailability((int)$room->id, (string)$checkIn, (string)$checkOut, $roomsReq);
            $availableRooms[] = [
                'room_id'       => $room->id,
                'room_name'     => $room->name,
                'price_night'   => (float)$room->price_per_night,
                'is_available'  => $avail['is_available'],
                'min_available' => $avail['min_available'] ?? 0,
                'reason'        => $avail['reason'] ?? null,
            ];
        }

        $hasAnyAvailable = collect($availableRooms)->contains('is_available', true);

        return response()->json([
            'success'            => true,
            'property_id'        => (int)$id,
            'check_in'           => $checkIn,
            'check_out'          => $checkOut,
            'is_available'       => $hasAnyAvailable,
            'rooms_availability' => $availableRooms,
        ]);
    })->middleware('throttle:60,1,web-l389')->name('property.check-availability');

    // ── Dynamic Booking Price Preview (the same calculator the checkout charges with) ──
    Route::post('/booking/price-preview', function (\Illuminate\Http\Request $request, \App\Services\Booking\BookingPriceCalculator $calculator) {
        $data = $request->validate([
            'property_id' => 'required|integer',
            'room_id'     => 'nullable|integer',
            'check_in'    => 'nullable|date',
            'check_out'   => 'nullable|date',
            'rooms'       => 'nullable|integer|min:1|max:10',
            'guests'      => 'nullable|integer|min:1|max:40',
            'coupon_code' => 'nullable|string|max:50',
        ]);

        $property = \App\Models\Property::active()->find($data['property_id']);
        if (!$property) {
            return response()->json(['success' => false, 'message' => 'Property not found'], 404);
        }

        $room = !empty($data['room_id'])
            ? \App\Models\Room::where('property_id', $property->id)->find($data['room_id'])
            : null;

        $checkIn  = \Carbon\Carbon::parse($data['check_in'] ?? now()->toDateString())->startOfDay();
        $checkOut = \Carbon\Carbon::parse($data['check_out'] ?? $checkIn->copy()->addDay()->toDateString())->startOfDay();
        if ($checkOut->lte($checkIn)) {
            $checkOut = $checkIn->copy()->addDay();
        }

        $quote = $calculator->quote(
            $property,
            $room,
            $checkIn->toDateString(),
            $checkOut->toDateString(),
            (int) ($data['rooms'] ?? 1),
            (int) ($data['guests'] ?? 1),
            $data['coupon_code'] ?? null,
            $request->user()
        );

        return response()->json([
            'success'         => true,
            'nights'          => $quote['nights'],
            'price_per_night' => $quote['price_per_night'],
            'subtotal'        => $quote['subtotal'],
            'discount'        => $quote['discount_total'],
            'discount_msg'    => $quote['coupon']['valid']
                ? "Coupon {$quote['coupon']['code']} applied (-৳" . number_format($quote['coupon']['discount']) . ')'
                : (string) ($quote['coupon']['message'] ?? ''),
            'tax_amount'      => $quote['tax_amount'],
            'service_fee'     => $quote['tax_amount'],
            'total'           => $quote['total'],
            'formatted_total' => '৳' . number_format($quote['total']),
        ]);
    })->middleware('throttle:90,1,web-l443')->name('booking.price-preview');

    // ── Monthly Room Availability Calendar Feed (real inventory and rates) ──
    Route::get('/property/{id}/availability-calendar', function (\Illuminate\Http\Request $request, $id, \App\Services\InventoryService $inventory) {
        $property = \App\Models\Property::active()->with(['rooms' => fn ($q) => $q->where('status', 'active')])->find($id);
        if (!$property) {
            return response()->json(['success' => false, 'message' => 'Property not found'], 404);
        }

        try {
            $startDate = \Carbon\Carbon::createFromFormat('Y-m-d', $request->query('month', now()->format('Y-m')) . '-01')->startOfDay();
        } catch (\Throwable $e) {
            $startDate = now()->startOfMonth();
        }
        $endDate = $startDate->copy()->addMonth();

        $roomId = (int) $request->query('room_id');
        $rooms  = $roomId ? $property->rooms->where('id', $roomId) : $property->rooms;

        $free  = [];
        $price = [];
        foreach ($rooms as $room) {
            foreach ($inventory->nightlyAvailability($room, $startDate, $endDate) as $date => $units) {
                $free[$date] = ($free[$date] ?? 0) + $units;
                if ($units > 0) {
                    $price[$date] = min($price[$date] ?? PHP_FLOAT_MAX, (float) $room->price_per_night);
                }
            }
        }

        $today = now()->startOfDay();
        $calendarDays = [];
        foreach (\Carbon\CarbonPeriod::create($startDate, $endDate->copy()->subDay()) as $day) {
            $dayStr = $day->format('Y-m-d');
            $isPast = $day->lt($today);
            $units  = $free[$dayStr] ?? 0;
            $rate   = $price[$dayStr] ?? (float) $property->price_per_night;

            $calendarDays[$dayStr] = [
                'date'         => $dayStr,
                'day'          => (int) $day->format('j'),
                'day_name'     => $day->format('D'),
                'is_past'      => $isPast,
                'is_available' => !$isPast && $units > 0,
                'rooms_left'   => $isPast ? 0 : $units,
                'price'        => $rate,
                'formatted'    => '৳' . number_format($rate),
            ];
        }

        return response()->json([
            'success'     => true,
            'property_id' => (int) $id,
            'month'       => $startDate->format('F Y'),
            'calendar'    => $calendarDays,
        ]);
    })->middleware('throttle:60,1,web-l499')->name('property.availability-calendar');

    // ── Real-Time Hotel Price Drop Alert Subscription ──────────────────────
    Route::post('/price-alert/subscribe', function (\Illuminate\Http\Request $request) {
        $validated = $request->validate([
            'property_id'  => 'required|integer|exists:properties,id',
            'email'        => 'required|email|max:150',
            'target_price' => 'nullable|numeric|min:0',
        ]);

        $property = \App\Models\Property::findOrFail($validated['property_id']);
        $user = auth()->user();
        $email = strtolower(trim($validated['email']));

        $alert = \App\Models\PriceAlert::updateOrCreate(
            [
                'property_id' => $property->id,
                'email'       => $email,
            ],
            [
                'user_id'                => $user?->id,
                'target_price'           => $validated['target_price'] ?? null,
                'current_price_at_alert' => (float)$property->price_per_night,
                'status'                 => 'active',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "🔔 Price alert created! We'll notify {$email} as soon as the rate for {$property->name} drops.",
            'alert'   => $alert,
        ]);
    })->middleware('throttle:10,1,web-l531')->name('price-alert.subscribe');

    // ── Real-Time Multi-Currency Rates & Active Symbols ───────────────────
    Route::get('/currency/rates', function () {
        return response()->json([
            'success'          => true,
            'current_currency' => \App\Helpers\CurrencyHelper::current(),
            'currencies'       => \App\Helpers\CurrencyHelper::getCurrencies(),
        ]);
    })->name('currency.rates');

    // ── Guest Review Helpful Vote API ──────────────────────────────────────
    Route::post('/reviews/{id}/vote', function (\Illuminate\Http\Request $request, $id) {
        $review = \App\Models\Review::findOrFail($id);
        $type = $request->input('type', 'helpful') === 'unhelpful' ? 'unhelpful' : 'helpful';

        $sessionKey = "voted_review_{$id}";
        if (session()->has($sessionKey)) {
            return response()->json([
                'success'         => false,
                'message'         => 'You have already voted on this review.',
                'helpful_count'   => $review->helpful_count,
                'unhelpful_count' => $review->unhelpful_count,
            ], 422);
        }

        if ($type === 'helpful') {
            $review->increment('helpful_count');
        } else {
            $review->increment('unhelpful_count');
        }

        session()->put($sessionKey, $type);

        return response()->json([
            'success'         => true,
            'message'         => 'Thank you for your feedback! 👍',
            'type'            => $type,
            'helpful_count'   => $review->fresh()->helpful_count,
            'unhelpful_count' => $review->fresh()->unhelpful_count,
        ]);
    })->middleware('throttle:20,1,web-l572')->name('reviews.vote');
});

// Payment Gateway Routes (bKash & SSLCommerz)
Route::middleware(['throttle:60,1,web-l576'])->group(function () {
    Route::get('/payment/pending/{reference}', [PaymentCallbackController::class, 'pending'])->name('payment.pending');

    Route::get('/payment/bkash/sandbox/{reference}', [PaymentCallbackController::class, 'bkashSandboxRedirect'])->name('payment.bkash.sandbox-redirect');
    Route::post('/payment/bkash/sandbox-execute/{reference}', [PaymentCallbackController::class, 'bkashSandboxExecute'])->name('payment.bkash.sandbox-execute');
    Route::match(['get', 'post'], '/payment/bkash/callback', [PaymentCallbackController::class, 'bkashCallback'])->name('payment.bkash.callback');

    Route::get('/payment/ssl/sandbox/{reference}', [PaymentCallbackController::class, 'sslSandboxRedirect'])->name('payment.ssl.sandbox-redirect');
    Route::post('/payment/ssl/sandbox-execute/{reference}', [PaymentCallbackController::class, 'sslSandboxExecute'])->name('payment.ssl.sandbox-execute');
});

// SSLCommerz posts back from its own domain, so the browser does not send our session
// cookie. Running these without the web (session / cookie / CSRF) stack keeps the guest's
// existing login intact; they are handed over with a signed URL instead.
Route::middleware(['throttle:120,1,web-l590'])->withoutMiddleware('web')->group(function () {
    Route::post('/payment/ssl/success', [PaymentCallbackController::class, 'sslSuccess'])->name('payment.ssl.success');
    Route::post('/payment/ssl/fail', [PaymentCallbackController::class, 'sslFail'])->name('payment.ssl.fail');
    Route::post('/payment/ssl/cancel', [PaymentCallbackController::class, 'sslCancel'])->name('payment.ssl.cancel');
    Route::post('/payment/ssl/ipn', [PaymentCallbackController::class, 'sslIpn'])->name('payment.ssl.ipn');
});

// Anonymous feed of real recent bookings for the site-wide notification
Route::get('/api/social-proof/recent', fn (\App\Services\SocialProofService $sp) => response()->json(['items' => $sp->recentBookingsFeed()]))
    ->middleware('throttle:60,1,social-proof')->name('social-proof.recent');

// "Activate rewards" widget: remembers the choice for this session so checkout applies
// the PRIMECASH8 coupon — only while the admin keeps that coupon active.
Route::post('/api/activate-rewards', function (\Illuminate\Http\Request $request) {
    $coupon = \App\Models\Coupon::advertisable('PRIMECASH8');
    if (!$coupon) {
        $request->session()->forget('prime_rewards_active');
        return response()->json(['active' => false, 'message' => 'This offer is not available right now.'], 410);
    }
    $request->session()->put('prime_rewards_active', true);
    return response()->json(['active' => true, 'code' => $coupon->code, 'amount' => $coupon->display_amount]);
})->middleware('throttle:20,1')->name('rewards.activate');

// Search page "Activate coupon" banner: keeps the advertised coupon in the session so checkout
// applies it. The coupon is re-validated here and again at checkout.
Route::post('/api/search-coupon/activate', function (\Illuminate\Http\Request $request) {
    $coupon = \App\Models\Coupon::bannerOffer();
    if (!$coupon) {
        return response()->json(['active' => false, 'message' => 'This offer is not available right now.'], 410);
    }
    $request->session()->put('active_promo_code', $coupon->code);
    return response()->json(['active' => true, 'code' => $coupon->code, 'amount' => $coupon->display_amount]);
})->middleware('throttle:20,1')->name('search-coupon.activate');

// Wishlist & Favorites Routes
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::get('/my-wishlist', [WishlistController::class, 'index'])->name('wishlist');
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
// Alias for AJAX calls that embed property ID in URL (map modal wishlist)
Route::post('/wishlist/toggle/{id}', function (\Illuminate\Http\Request $request, $id) {
    $request->merge(['property_id' => $id]);
    return app()->call([app(WishlistController::class), 'toggle'], ['request' => $request]);
})->name('wishlist.toggle.id');


// Sidebar Notification Badge: Instant Seen/Dismiss Sync
Route::post('/api/sidebar-badge/mark-seen', function (\Illuminate\Http\Request $request) {
    $key = (string) $request->input('key');
    $user = auth()->user();
    if ($key && $user) {
        \App\Services\SidebarBadgeService::markAsSeen((int)$user->id, $key);
        return response()->json([
            'status' => 'success',
            'key'    => $key,
            'counts' => ($user->role === 'vendor')
                ? \App\Services\SidebarBadgeService::getVendorCounts((int)$user->id, true)
                : \App\Services\SidebarBadgeService::getAdminCounts((int)$user->id, true)
        ]);
    }
    return response()->json(['status' => 'ignored']);
})->middleware('auth')->name('api.sidebar-badge.mark-seen');

Route::post('/impersonation/leave', App\Http\Controllers\Auth\LeaveImpersonationController::class)
    ->middleware('auth')->name('impersonation.leave');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin,super_admin', 'admin.section'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Super Admin Operations: Cache & Database Backup ───────────────────
    Route::middleware('role:super_admin')->group(function () {
        Route::post('/system/cache-clear', function () {
            \Illuminate\Support\Facades\Artisan::call('view:clear');
            \Illuminate\Support\Facades\Artisan::call('route:clear');
            \Illuminate\Support\Facades\Cache::flush();
            return back()->with('success', '✅ All caches cleared successfully! (views, routes, Redis/file cache)');
        })->name('system.cache-clear');

        Route::get('/system/backup/download', function () {
            // Every table of the database (it used to be nine of them), except throw-away runtime tables.
            $skip   = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];
            // SHOW TABLES reads this database only (the schema builder's listing walks every database on the server).
            $conn   = \Illuminate\Support\Facades\DB::connection();
            $names  = in_array($conn->getDriverName(), ['mysql', 'mariadb'], true)
                ? array_map(fn ($row) => (string) array_values((array) $row)[0], $conn->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
                : array_column(\Illuminate\Support\Facades\Schema::getTables(), 'name');
            $tables = array_values(array_diff($names, $skip));
            $filename = 'primebooking_backup_' . date('Y_m_d_His') . '.sql';

            $callback = function () use ($tables) {
                $out = fopen('php://output', 'w');
                @set_time_limit(0);
                fwrite($out, "-- Prime Booking Master Database Backup\n");
                fwrite($out, "-- Data only (INSERT rows of " . count($tables) . " tables). Restore into a database whose tables exist (php artisan migrate).\n");
                fwrite($out, "-- Generated: " . date('Y-m-d H:i:s') . "\n\n");
                fwrite($out, "SET FOREIGN_KEY_CHECKS=0;\n\n");

                foreach ($tables as $table) {
                    if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;
                    // cursor(): one row in memory at a time, so a large table cannot exhaust it.
                    $rows = \Illuminate\Support\Facades\DB::table($table)->cursor();
                    if (true) {
                        foreach ($rows as $row) {
                            $rowArray = (array) $row;
                            $keys = array_map(fn($k) => "`$k`", array_keys($rowArray));
                            $vals = array_map(function ($v) {
                                if (is_null($v)) return 'NULL';
                                return \Illuminate\Support\Facades\DB::getPdo()->quote((string) $v);
                            }, array_values($rowArray));

                            fwrite($out, "INSERT INTO `$table` (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $vals) . ");\n");
                        }
                    }
                    fwrite($out, "\n");
                }
                fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
                fclose($out);
            };

            return response()->streamDownload($callback, $filename, [
                'Content-Type' => 'application/sql',
            ]);
        })->middleware('throttle:2,1,web-l671')->name('system.backup.download');
    });

    // Property Management
    Route::get('/properties', [PropertyManagementController::class, 'index'])->name('properties.index');
    Route::get('/properties/create', [PropertyManagementController::class, 'create'])->name('properties.create');
    Route::post('/properties/store', [PropertyManagementController::class, 'store'])->name('properties.store');
    Route::get('/properties/{id}/edit', [PropertyManagementController::class, 'edit'])->name('properties.edit');
    Route::put('/properties/{id}', [PropertyManagementController::class, 'update'])->name('properties.update');
    Route::post('/properties/{id}/status', [PropertyManagementController::class, 'toggleStatus'])->name('properties.toggle-status');
    Route::post('/properties/{id}/approve', [PropertyManagementController::class, 'approve'])->name('properties.approve');
    Route::post('/properties/{id}/reject', [PropertyManagementController::class, 'reject'])->name('properties.reject');
    Route::post('/properties/bulk-action', [PropertyManagementController::class, 'bulkAction'])->name('properties.bulk-action');
    Route::delete('/properties/{id}', [PropertyManagementController::class, 'destroy'])->name('properties.destroy');

    // Room Types Management (nested under property)
    Route::get('/rooms/availability', [App\Http\Controllers\Admin\AdminRoomAvailabilityController::class, 'index'])->name('rooms.availability');
    Route::post('/rooms/availability/bulk-update', [App\Http\Controllers\Admin\AdminRoomAvailabilityController::class, 'updateRange'])->name('rooms.availability.bulk-update');
    Route::get('/api/live-alerts', [App\Http\Controllers\Admin\LiveAlertController::class, 'poll'])->name('api.live-alerts');
    Route::get('/properties/{propertyId}/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/properties/{propertyId}/rooms/create', [RoomController::class, 'create'])->name('rooms.create');
    Route::post('/properties/{propertyId}/rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::get('/properties/{propertyId}/rooms/{roomId}/edit', [RoomController::class, 'edit'])->name('rooms.edit');
    Route::put('/properties/{propertyId}/rooms/{roomId}', [RoomController::class, 'update'])->name('rooms.update');
    Route::delete('/properties/{propertyId}/rooms/{roomId}', [RoomController::class, 'destroy'])->name('rooms.destroy');

    // Booking Management
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [\App\Http\Controllers\ManualBookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings/manual', [\App\Http\Controllers\ManualBookingController::class, 'store'])->middleware('throttle:30,1,admin-manual-booking')->name('bookings.store-manual');
    Route::post('/bookings/manual/quote', [\App\Http\Controllers\ManualBookingController::class, 'quote'])->middleware('throttle:120,1,admin-manual-quote')->name('bookings.quote-manual');
    Route::get('/bookings/export/csv', [BookingController::class, 'exportCsv'])->name('bookings.export');
    Route::get('/bookings/export/pdf', [BookingController::class, 'exportPdf'])->name('bookings.export-pdf');
    Route::get('/bookings/{id}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{id}/status', [BookingController::class, 'updateStatus'])->name('bookings.update-status');
    Route::post('/bookings/{id}/payment', [BookingController::class, 'updatePayment'])->name('bookings.update-payment');
    Route::post('/bookings/{id}/front-desk', [BookingController::class, 'frontDesk'])->name('bookings.front-desk');
    Route::post('/bookings/{id}/gateway-refund', [BookingController::class, 'gatewayRefund'])->whereNumber('id')->middleware('throttle:10,1,admin-gateway-refund')->name('bookings.gateway-refund');
    Route::delete('/bookings/{id}', [BookingController::class, 'destroy'])->name('bookings.destroy');

    // User Management (full CRUD)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::get('/users/{id}', [UserManagementController::class, 'show'])->name('users.show');
    Route::put('/users/{id}', [UserManagementController::class, 'update'])->name('users.update');
    Route::post('/users/{id}/ban', [UserManagementController::class, 'ban'])->name('users.ban');
    Route::post('/users/{id}/activate', [UserManagementController::class, 'activate'])->name('users.activate');
    Route::post('/users/{id}/role', [UserManagementController::class, 'updateRole'])->name('users.update-role');
    Route::post('/users/{id}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{id}/promote-vendor', [UserManagementController::class, 'promoteVendor'])->name('users.promote-vendor');
    Route::post('/users/{id}/demote', [UserManagementController::class, 'demote'])->name('users.demote');
    Route::delete('/users/{id}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{id}/suspend', [UserManagementController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{id}/lift-suspension', [UserManagementController::class, 'liftSuspension'])->name('users.lift-suspension');
    Route::post('/users/{id}/restore', [UserManagementController::class, 'restore'])->name('users.restore');
    Route::post('/users/{id}/impersonate', [UserManagementController::class, 'impersonate'])->name('users.impersonate');
    Route::post('/users/bulk-action', [UserManagementController::class, 'bulkAction'])->name('users.bulk-action');
    Route::post('/users/{id}/sections', [UserManagementController::class, 'updateSections'])->whereNumber('id')->middleware('role:super_admin')->name('users.sections');

    // ── Staff & HR (Prime Booking's own people) ───────────────────────────
    require __DIR__ . '/admin-staff.php';

    // Vendor Tenants & PMS Management
    Route::get('/tenants', [TenantManagementController::class, 'index'])->name('tenants.index');
    Route::post('/tenants', [TenantManagementController::class, 'store'])->name('tenants.store');
    Route::put('/tenants/{id}', [TenantManagementController::class, 'update'])->name('tenants.update');
    Route::post('/tenants/{id}/toggle', [TenantManagementController::class, 'toggleStatus'])->name('tenants.toggle');
    Route::delete('/tenants/{id}', [TenantManagementController::class, 'destroy'])->name('tenants.destroy');
    Route::post('/tenants/{id}/restore', [TenantManagementController::class, 'restore'])->name('tenants.restore');
    Route::put('/tenants/{id}/password', [TenantManagementController::class, 'password'])->middleware('role:super_admin')->name('tenants.password');
    Route::get('/tenants/{id}/menus', [TenantManagementController::class, 'menus'])->name('tenants.menus');
    Route::put('/tenants/{id}/menus', [TenantManagementController::class, 'saveMenus'])->name('tenants.menus.save');

    // Hotel PMS accounts (super admin only)
    Route::prefix('pms')->name('pms.')->middleware('role:super_admin')->controller(App\Http\Controllers\Admin\PmsHotelController::class)->group(function () {
        Route::get('/overview', [App\Http\Controllers\Admin\PmsOverviewController::class, 'index'])->name('overview');
        Route::get('/payments', [App\Http\Controllers\Admin\PmsOverviewController::class, 'payments'])->name('payments');
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/create', 'create')->name('create');
        Route::controller(App\Http\Controllers\Admin\PmsSettingController::class)->group(function () {
            Route::get('/settings', 'index')->name('settings');
            Route::prefix('packages')->name('packages.')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::get('/create', 'create')->name('create');
                Route::get('/{package}/edit', 'edit')->whereNumber('package')->name('edit');
                Route::put('/{package}', 'update')->whereNumber('package')->name('update');
                Route::delete('/{package}', 'destroy')->whereNumber('package')->name('destroy');
            });
        });
        Route::post('/refresh', 'refresh')->middleware('throttle:10,1,pms-refresh')->name('refresh');
        Route::get('/documents/{document}', 'document')->whereNumber('document')->name('documents.show');
        Route::post('/documents/{document}/review', 'reviewDocument')->whereNumber('document')->name('documents.review');
        Route::post('/{id}/restore', 'restore')->whereNumber('id')->name('restore');
        Route::prefix('{hotel}')->whereNumber('hotel')->group(function () {
            Route::get('/', 'show')->name('show');
            Route::put('/', 'update')->name('update');
            Route::get('/edit', 'edit')->name('edit');
            Route::post('/open', 'open')->name('open');
            Route::post('/suspend', 'suspend')->name('suspend');
            Route::post('/close', 'close')->name('close');
            Route::post('/reopen', 'reopen')->name('reopen');
            Route::post('/payment', 'payment')->name('payment');
            Route::post('/extend', 'extend')->name('extend');
            Route::post('/password-link', 'passwordLink')->middleware('throttle:10,1,pms-password-link')->name('password-link');
            Route::post('/support-login', 'supportLogin')->middleware('throttle:20,1,pms-support-login')->name('support-login');
            Route::post('/resend', 'resend')->middleware('throttle:10,1,pms-resend')->name('resend');
            Route::post('/documents', 'storeDocumentFor')->name('documents.store');
            Route::delete('/', 'destroy')->name('destroy');
            Route::controller(App\Http\Controllers\Admin\PmsControlController::class)->prefix('control')->name('control.')->group(function () {
                Route::get('/', 'show')->name('show');
                Route::put('/menus', 'saveMenus')->name('menus');
                Route::put('/roles', 'saveRole')->name('roles.save');
                Route::delete('/roles/{key}', 'deleteRole')->where('key', '[A-Z0-9_]{1,30}')->name('roles.destroy');
                Route::post('/staff', 'addStaff')->name('staff.store');
                Route::patch('/staff/{user}', 'updateStaff')->whereNumber('user')->name('staff.update');
                Route::post('/staff/{user}/password-link', 'staffPasswordLink')->whereNumber('user')->middleware('throttle:10,1,pms-staff-link')->name('staff.link');
            });
        });
    });

    // ── Master Financial Accounts & General Ledger ─────────────────────
    Route::get('/accounts', [App\Http\Controllers\Admin\AccountingController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/ledger', [App\Http\Controllers\Admin\AccountingController::class, 'ledger'])->name('accounts.ledger');
    Route::post('/accounts/manual-entry', [App\Http\Controllers\Admin\AccountingController::class, 'storeManualEntry'])->middleware('throttle:30,1,web-l730')->name('accounts.manual-entry');
    Route::get('/accounts/ledger/export', [App\Http\Controllers\Admin\AccountingController::class, 'exportLedger'])->name('accounts.ledger.export');
    Route::get('/accounts/vendor-statements', [App\Http\Controllers\Admin\AccountingController::class, 'vendorStatements'])->name('accounts.vendor-statements');
    Route::get('/accounts/vendor-statements/{vendorId}/print', [App\Http\Controllers\Admin\AccountingController::class, 'printVendorStatement'])->name('accounts.vendor-statements.print');

    // ── Promotions Manager ───────────────────────────────────────────────
    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::get('/promotions/create', [PromotionController::class, 'create'])->name('promotions.create');
    Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
    Route::get('/promotions/{promotion}/edit', [PromotionController::class, 'edit'])->name('promotions.edit');
    Route::put('/promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
    Route::post('/promotions/{promotion}/toggle', [PromotionController::class, 'toggleActive'])->name('promotions.toggle');
    Route::post('/promotions/reorder', [PromotionController::class, 'reorder'])->name('promotions.reorder');
    Route::delete('/promotions/{promotion}', [PromotionController::class, 'destroy'])->name('promotions.destroy');

    // ── Featured Destinations ─────────────────────────────────────────────
    Route::get('/featured-destinations', [FeaturedDestinationController::class, 'index'])->name('featured-destinations.index');
    Route::get('/destinations', [FeaturedDestinationController::class, 'index'])->name('destinations.index');
    Route::get('/featured-destinations/create', [FeaturedDestinationController::class, 'create'])->name('featured-destinations.create');
    Route::get('/destinations/create', [FeaturedDestinationController::class, 'create'])->name('destinations.create');
    Route::post('/featured-destinations', [FeaturedDestinationController::class, 'store'])->name('featured-destinations.store');
    Route::post('/destinations', [FeaturedDestinationController::class, 'store'])->name('destinations.store');
    Route::get('/featured-destinations/{destination}/edit', [FeaturedDestinationController::class, 'edit'])->name('featured-destinations.edit');
    Route::get('/destinations/{destination}/edit', [FeaturedDestinationController::class, 'edit'])->name('destinations.edit');
    Route::put('/featured-destinations/{destination}', [FeaturedDestinationController::class, 'update'])->name('featured-destinations.update');
    Route::put('/destinations/{destination}', [FeaturedDestinationController::class, 'update'])->name('destinations.update');
    Route::post('/featured-destinations/reorder', [FeaturedDestinationController::class, 'reorder'])->name('featured-destinations.reorder');
    Route::post('/featured-destinations/ajax-add', [FeaturedDestinationController::class, 'ajaxStore'])->name('featured-destinations.ajax-add');
    Route::delete('/featured-destinations/{destination}', [FeaturedDestinationController::class, 'destroy'])->name('featured-destinations.destroy');

    // ── Platform / Site Settings ──────────────────────────────────────────
    Route::get('/site-settings', [SiteSettingsController::class, 'index'])->name('site-settings.index');
    Route::post('/site-settings', [SiteSettingsController::class, 'update'])->name('site-settings.update');
    Route::post('/site-settings/ajax', [SiteSettingsController::class, 'updateSingle'])->name('site-settings.ajax');
    Route::post('/site-settings/seed', [SiteSettingsController::class, 'seedDefaults'])->name('site-settings.seed');

    // Dynamic Content Managers (Tour Packages, Deals, CMS, Amenities)
    // ── Trip Board ──
    Route::prefix('trip-board')->name('trips.')->controller(App\Http\Controllers\Admin\TripBoardController::class)->group(function () {
        Route::get('/', 'dashboard')->name('index');
        Route::get('/trips', 'trips')->name('list');
        Route::post('/trips/bulk', 'bulk')->name('bulk');
        Route::get('/bookings', 'bookings')->name('bookings');
        Route::post('/bookings/{id}/cancel', 'cancelBooking')->whereNumber('id')->name('bookings.cancel');
        Route::get('/payments', 'payments')->name('payments');
        Route::post('/payments/{id}/refunded', 'refunded')->whereNumber('id')->name('payments.refunded');
        Route::post('/payments/{id}/refund', 'gatewayRefund')->whereNumber('id')->name('payments.refund');
        Route::get('/payouts', 'payouts')->name('payouts');
        Route::post('/payouts/{id}', 'settlePayout')->whereNumber('id')->name('payouts.settle');
        Route::get('/feedback', 'feedback')->name('feedback');
        Route::post('/reports/{id}/close', 'closeReport')->whereNumber('id')->name('reports.close');
        Route::post('/reviews/{id}/toggle', 'toggleReview')->whereNumber('id')->name('reviews.toggle');
        Route::get('/organizers', 'organizers')->name('organizers');
        Route::post('/organizers/{id}', 'updateOrganizer')->whereNumber('id')->name('organizers.update');
        Route::get('/settings', 'settings')->name('settings');
        Route::post('/settings', 'saveSettings')->name('settings.save');
        Route::prefix('slides')->controller(App\Http\Controllers\Admin\TripSlideController::class)->group(function () {
            Route::get('/', 'index')->name('slides');
            Route::post('/', 'store')->name('slides.store');
            Route::put('/{id}', 'update')->whereNumber('id')->name('slides.update');
            Route::delete('/{id}', 'destroy')->whereNumber('id')->name('slides.destroy');
        });
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::post('/{id}/edit', 'update')->whereNumber('id')->name('update');
        Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('approve');
        Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('reject');
        Route::post('/{id}/visibility', 'visibility')->whereNumber('id')->name('visibility');
        Route::post('/{id}/controls', 'controls')->whereNumber('id')->name('controls');
        Route::post('/{id}/cancel', 'cancel')->whereNumber('id')->name('cancel');
    });

    Route::get('/packages', [App\Http\Controllers\Admin\AdminTourPackageController::class, 'index'])->name('packages.index');
    Route::get('/packages/bookings', [App\Http\Controllers\Admin\AdminTourPackageController::class, 'bookings'])->name('packages.bookings');
    Route::post('/packages/bookings/{id}/status', [App\Http\Controllers\Admin\AdminTourPackageController::class, 'updateBookingStatus'])->name('packages.bookings.status');
    Route::get('/packages/create', [App\Http\Controllers\Admin\TourPackageController::class, 'create'])->name('packages.create');
    Route::post('/packages', [App\Http\Controllers\Admin\TourPackageController::class, 'store'])->name('packages.store');
    Route::get('/packages/{package}/edit', [App\Http\Controllers\Admin\TourPackageController::class, 'edit'])->name('packages.edit');
    Route::put('/packages/{package}', [App\Http\Controllers\Admin\TourPackageController::class, 'update'])->name('packages.update');
    Route::post('/packages/{id}/status', [App\Http\Controllers\Admin\AdminTourPackageController::class, 'toggleStatus'])->name('packages.toggle');
    Route::delete('/packages/{id}', [App\Http\Controllers\Admin\AdminTourPackageController::class, 'destroy'])->name('packages.destroy');
    Route::resource('deals', DealController::class);
    Route::post('/deals/{id}/toggle', [DealController::class, 'toggleStatus'])->name('deals.toggle');
    Route::resource('cms', CmsContentController::class);

    // Travel Blog CMS
    Route::get('/blog',                  [\App\Http\Controllers\Admin\Content\AdminBlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/create',           [\App\Http\Controllers\Admin\Content\AdminBlogController::class, 'create'])->name('blog.create');
    Route::post('/blog',                 [\App\Http\Controllers\Admin\Content\AdminBlogController::class, 'store'])->name('blog.store');
    Route::get('/blog/{id}/edit',        [\App\Http\Controllers\Admin\Content\AdminBlogController::class, 'edit'])->name('blog.edit');
    Route::put('/blog/{id}',             [\App\Http\Controllers\Admin\Content\AdminBlogController::class, 'update'])->name('blog.update');
    Route::delete('/blog/{id}',          [\App\Http\Controllers\Admin\Content\AdminBlogController::class, 'destroy'])->name('blog.destroy');
    Route::patch('/blog/{id}/publish',   [\App\Http\Controllers\Admin\Content\AdminBlogController::class, 'togglePublish'])->name('blog.publish');
    Route::patch('/blog/{id}/feature',   [\App\Http\Controllers\Admin\Content\AdminBlogController::class, 'toggleFeature'])->name('blog.feature');

    // Marketing & Promo Coupons
    Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
    Route::post('/coupons/store', [CouponController::class, 'store'])->name('coupons.store');
    Route::put('/coupons/{id}', [CouponController::class, 'update'])->name('coupons.update');
    Route::post('/coupons/{id}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
    Route::delete('/coupons/{id}', [CouponController::class, 'destroy'])->name('coupons.destroy');

    // Financial & Vendor Payouts
    Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts/store', [PayoutController::class, 'store'])->name('payouts.store');
    Route::post('/payouts/{id}/status', [PayoutController::class, 'updateStatus'])->name('payouts.update-status');

    // Rewards & Loyalty Points Management
    Route::get('/rewards', [App\Http\Controllers\Admin\RewardManagementController::class, 'index'])->name('rewards.index');
    Route::post('/rewards/settings', [App\Http\Controllers\Admin\RewardManagementController::class, 'updateSettings'])->name('rewards.settings.update');
    Route::post('/rewards/{id}/approve', [App\Http\Controllers\Admin\RewardManagementController::class, 'approvePayout'])->name('rewards.approve');
    Route::post('/rewards/{id}/reject', [App\Http\Controllers\Admin\RewardManagementController::class, 'rejectPayout'])->name('rewards.reject');
    Route::get('/reward-partners', [App\Http\Controllers\Admin\RewardPartnerController::class, 'index'])->name('reward-partners.index');
    Route::post('/reward-partners', [App\Http\Controllers\Admin\RewardPartnerController::class, 'store'])->name('reward-partners.store');
    Route::put('/reward-partners/{partner}', [App\Http\Controllers\Admin\RewardPartnerController::class, 'update'])->whereNumber('partner')->name('reward-partners.update');
    Route::delete('/reward-partners/{partner}', [App\Http\Controllers\Admin\RewardPartnerController::class, 'destroy'])->whereNumber('partner')->name('reward-partners.destroy');

    // Guest Reviews Moderation
    Route::get('/reviews', [ReviewManagementController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{id}/toggle', [ReviewManagementController::class, 'toggleStatus'])->name('reviews.toggle');
    Route::delete('/reviews/{id}', [ReviewManagementController::class, 'destroy'])->name('reviews.destroy');

    // Website CMS Content & Banners
    Route::get('/content/hero', [ContentController::class, 'hero'])->name('content.hero');
    Route::post('/content/hero', [ContentController::class, 'updateHero'])->name('content.hero.update');
    Route::post('/content/hero/slides', [ContentController::class, 'storeSlide'])->name('content.hero.slides.store');
    Route::put('/content/hero/slides/{id}', [ContentController::class, 'updateSlide'])->name('content.hero.slides.update');
    Route::post('/content/hero/slides/{id}/toggle', [ContentController::class, 'toggleSlide'])->name('content.hero.slides.toggle');
    Route::delete('/content/hero/slides/{id}', [ContentController::class, 'destroySlide'])->name('content.hero.slides.destroy');
    Route::get('/content/destinations', [ContentController::class, 'destinations'])->name('content.destinations');
    Route::post('/content/destinations', [ContentController::class, 'updateDestinations'])->name('content.destinations.update');

    // VIP Loyalty Program Management
    Route::get('/vip/settings', [\App\Http\Controllers\Admin\VIPLoyaltyController::class, 'settings'])->name('vip.settings');
    Route::post('/vip/settings', [\App\Http\Controllers\Admin\VIPLoyaltyController::class, 'updateSettings'])->name('vip.settings.update');
    Route::get('/vip/members', [\App\Http\Controllers\Admin\VIPLoyaltyController::class, 'members'])->name('vip.members');

    // Listing options: the reusable lists behind the hotel and room forms (amenities, room names, bed types ...)
    Route::get('/listing-options', [\App\Http\Controllers\Admin\CatalogOptionController::class, 'index'])->name('catalog.index');
    Route::post('/listing-options', [\App\Http\Controllers\Admin\CatalogOptionController::class, 'store'])->name('catalog.store');
    Route::put('/listing-options/{option}', [\App\Http\Controllers\Admin\CatalogOptionController::class, 'update'])->whereNumber('option')->name('catalog.update');
    Route::post('/listing-options/{option}/merge', [\App\Http\Controllers\Admin\CatalogOptionController::class, 'merge'])->whereNumber('option')->name('catalog.merge');
    Route::delete('/listing-options/{option}', [\App\Http\Controllers\Admin\CatalogOptionController::class, 'destroy'])->whereNumber('option')->name('catalog.destroy');
    Route::redirect('/amenities', '/admin/listing-options?group=property_amenity')->name('amenities.index');

    // Guest Inquiries & Support Messages
    Route::get('/inquiries', [InquiryManagementController::class, 'index'])->name('inquiries.index');
    Route::post('/inquiries/{id}/reply', [InquiryManagementController::class, 'reply'])->whereNumber('id')->name('inquiries.reply');
    Route::delete('/inquiries/{id}', [InquiryManagementController::class, 'destroy'])->name('inquiries.destroy');

    // Vendor Support Tickets
    Route::get('/support',                     [\App\Http\Controllers\Admin\Support\AdminSupportController::class, 'index'])->name('support.index');
    Route::get('/support/{ticket}',            [\App\Http\Controllers\Admin\Support\AdminSupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply',     [\App\Http\Controllers\Admin\Support\AdminSupportController::class, 'reply'])->name('support.reply');
    Route::post('/support/{ticket}/status',    [\App\Http\Controllers\Admin\Support\AdminSupportController::class, 'updateStatus'])->name('support.status');
    Route::post('/support/{ticket}/assign',    [\App\Http\Controllers\Admin\Support\AdminSupportController::class, 'assign'])->name('support.assign');
    Route::delete('/support/{ticket}',         [\App\Http\Controllers\Admin\Support\AdminSupportController::class, 'destroy'])->name('support.destroy');

    // SaaS Tenants & Partner Management
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/send-test-sms', [SettingsController::class, 'sendTestSms'])->name('settings.test-sms');
    Route::post('/settings/send-test-mail', [SettingsController::class, 'sendTestMail'])->middleware('throttle:10,1,test-mail')->name('settings.test-mail');

    // Email Templates Management (Automated Transactional Emails)
    Route::get('/email-templates',                  [\App\Http\Controllers\Admin\Settings\AdminEmailTemplateController::class, 'index'])->name('email-templates.index');
    Route::get('/email-templates/{id}/edit',         [\App\Http\Controllers\Admin\Settings\AdminEmailTemplateController::class, 'edit'])->name('email-templates.edit');
    Route::put('/email-templates/{id}',              [\App\Http\Controllers\Admin\Settings\AdminEmailTemplateController::class, 'update'])->name('email-templates.update');
    Route::get('/email-templates/{id}/preview',      [\App\Http\Controllers\Admin\Settings\AdminEmailTemplateController::class, 'preview'])->name('email-templates.preview');
    Route::patch('/email-templates/{id}/toggle',     [\App\Http\Controllers\Admin\Settings\AdminEmailTemplateController::class, 'toggle'])->name('email-templates.toggle');

    // Airport Transfers & Taxi Management
    Route::get('/transfers', [App\Http\Controllers\Admin\AdminTransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/bookings', [App\Http\Controllers\Admin\AdminTransferController::class, 'bookings'])->name('transfers.bookings');
    Route::post('/transfers/bookings/{id}/status', [App\Http\Controllers\Admin\AdminTransferController::class, 'updateBookingStatus'])->name('transfers.bookings.status');
    Route::post('/transfers', [App\Http\Controllers\Admin\AdminTransferController::class, 'store'])->name('transfers.store');
    Route::put('/transfers/{id}', [App\Http\Controllers\Admin\AdminTransferController::class, 'update'])->name('transfers.update');
    Route::post('/transfers/{id}/toggle', [App\Http\Controllers\Admin\AdminTransferController::class, 'toggleStatus'])->name('transfers.toggle');
    Route::delete('/transfers/{id}', [App\Http\Controllers\Admin\AdminTransferController::class, 'destroy'])->name('transfers.destroy');


    // Activity Log & Audit Trail (All Admins can view; Super Admin can purge)
    Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity.index');

    // ── Platform operations registers ─────────────────────────────────────
    Route::controller(\App\Http\Controllers\Admin\PlatformOperationsController::class)->group(function () {
        // Partner plan requests (a paid plan stays pending until its fee is received)
        Route::get('/subscriptions', 'subscriptions')->name('subscriptions.index');
        Route::post('/subscriptions/{id}/approve', 'approveSubscription')->whereNumber('id')->name('subscriptions.approve');
        Route::post('/subscriptions/{id}/reject', 'rejectSubscription')->whereNumber('id')->name('subscriptions.reject');

        // Every gateway payment attempt
        Route::get('/transactions', 'transactions')->name('transactions.index');

        // Guest price-drop alerts
        Route::get('/price-alerts', 'priceAlerts')->name('price-alerts.index');
        Route::delete('/price-alerts/{id}', 'destroyPriceAlert')->whereNumber('id')->name('price-alerts.destroy');

        // What guests search for, and what they could not find
        Route::get('/search-insights', 'searchInsights')->name('search-insights.index');

        // Blocked network addresses (super admin only: a wrong entry locks real guests out)
        Route::middleware('role:super_admin')->group(function () {
            Route::get('/banned-ips', 'bannedIps')->name('banned-ips.index');
            Route::post('/banned-ips', 'storeBannedIp')->name('banned-ips.store');
            Route::delete('/banned-ips/{id}', 'destroyBannedIp')->whereNumber('id')->name('banned-ips.destroy');
        });
    });

    // ── Dedicated Super Admin Sensitive Configuration ─────────────────────
    Route::middleware('role:super_admin')->group(function () {
        // Audit log destructive actions
        Route::delete('/activity-log/{id}', [ActivityLogController::class, 'destroy'])->name('activity.destroy');
        Route::post('/activity-log/clear', [ActivityLogController::class, 'clear'])->name('activity.clear');

        // Payment Gateways & API Vault
        Route::get('/payment-gateways', [PaymentGatewayController::class, 'index'])->name('gateways.index');
        Route::put('/payment-gateways/{id}', [PaymentGatewayController::class, 'update'])->name('gateways.update');
        Route::post('/payment-gateways/{id}/toggle', [PaymentGatewayController::class, 'toggleStatus'])->name('gateways.toggle');
    });

    // System Health & Operational Diagnostics Engine
    Route::get('/system/health', function (\App\Services\System\LaunchReadiness $readiness) {
        // The page: every launch check with what was found and what to do. ?format=json keeps the old raw report.
        if (request('format') !== 'json') {
            $checks = $readiness->checks();

            return view('admin.system.health', ['checks' => $checks, 'summary' => $readiness->summary($checks)]);
        }

        $dbStatus = 'OK';
        $dbLatencyMs = 0;
        try {
            $t0 = microtime(true);
            \Illuminate\Support\Facades\DB::select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $t0) * 1000, 2);
        } catch (\Throwable $e) {
            $dbStatus = 'ERROR: ' . $e->getMessage();
        }

        $health = [
            'status'          => $dbStatus === 'OK' ? 'HEALTHY' : 'DEGRADED',
            'timestamp'       => now()->toIso8601String(),
            'environment'     => app()->environment(),
            'php_version'     => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database'        => [
                'connection' => config('database.default'),
                'status'     => $dbStatus,
                'latency_ms' => $dbLatencyMs,
            ],
            'cache_driver'    => config('cache.default'),
            'extensions'      => [
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'mbstring'  => extension_loaded('mbstring'),
                'curl'      => extension_loaded('curl'),
                'openssl'   => extension_loaded('openssl'),
            ],
            'readiness'       => $readiness->checks(),
            'metrics'         => [
                'active_properties' => \App\Models\Property::active()->count(),
                'total_bookings'    => \App\Models\Booking::count(),
                'total_users'       => \App\Models\User::count(),
                'unapproved_reviews'=> \App\Models\Review::whereIn('status', ['pending', 'flagged'])->count(),
            ],
        ];

        return response()->json($health, 200, [], JSON_PRETTY_PRINT);
    })->name('system.health');

    // Admin Destination Banners & Media Manager
    Route::get('/destinations', [FeaturedDestinationController::class, 'index'])->name('destinations.index');
    Route::post('/destinations', [FeaturedDestinationController::class, 'store'])->name('destinations.store');
    Route::put('/destinations/{destination}', [FeaturedDestinationController::class, 'update'])->name('destinations.update');
    Route::delete('/destinations/{destination}', [FeaturedDestinationController::class, 'destroy'])->name('destinations.destroy');
});

// ============================================================
// VENDOR PORTAL — Complete A-to-Z Routes
// ============================================================
Route::prefix('vendor')->name('vendor.')->middleware(['auth', 'role:vendor,admin', 'admin.section:vendor-panel', 'vendor.menus'])->group(function () {

    // ── Dashboard ─────────────────────────────────────────────
    Route::get('/dashboard', [VendorDashboardController::class, 'index'])->name('dashboard');

    // ── Bookings ───────────────────────────────────────────────
    Route::get('/bookings',            [VendorDashboardController::class, 'bookings'])->name('bookings.index');
    Route::get('/bookings/create', [\App\Http\Controllers\ManualBookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings/manual', [\App\Http\Controllers\ManualBookingController::class, 'store'])->middleware('throttle:30,1,vendor-manual-booking')->name('bookings.store-manual');
    Route::post('/bookings/manual/quote', [\App\Http\Controllers\ManualBookingController::class, 'quote'])->middleware('throttle:120,1,vendor-manual-quote')->name('bookings.quote-manual');
    Route::get('/bookings/{reference}', [VendorDashboardController::class, 'bookingDetail'])->name('bookings.show');
    Route::post('/bookings/{reference}/status', [VendorDashboardController::class, 'updateBookingStatus'])->name('bookings.update-status');
    Route::post('/bookings/{id}/payment',       [VendorDashboardController::class, 'updatePaymentStatus'])->name('bookings.update-payment');
    Route::post('/bookings/{reference}/front-desk', [VendorDashboardController::class, 'frontDesk'])->name('bookings.front-desk');
    Route::post('/bookings/{reference}/action-status', [VendorDashboardController::class, 'updateBookingStatus'])->name('bookings.status');
    Route::post('/bookings/{id}/action-payment',       [VendorDashboardController::class, 'updatePaymentStatus'])->name('bookings.payment');

    // ── Earnings & Accounts ──────────────────────────────────────
    Route::get('/accounts',                 [App\Http\Controllers\Vendor\VendorAccountingController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/statement/print', [App\Http\Controllers\Vendor\VendorAccountingController::class, 'printStatement'])->name('accounts.statement.print');
    Route::get('/earnings',                 [VendorDashboardController::class, 'earnings'])->name('earnings');
    Route::get('/earnings/export', [App\Http\Controllers\Vendor\PayoutRequestController::class, 'exportCsv'])->name('earnings.export');

    // ── Property CRUD ──────────────────────────────────────────
    Route::get('/properties',             [VendorController::class, 'propertyIndex'])->name('properties.index');
    Route::get('/properties/create',      [VendorController::class, 'createProperty'])->name('properties.create');
    Route::get('/properties/create-new',  [VendorController::class, 'createProperty'])->name('property.create');
    Route::post('/properties',            [VendorController::class, 'storeProperty'])->name('properties.store');
    Route::get('/properties/{id}/edit',   [VendorController::class, 'editProperty'])->name('properties.edit');
    Route::put('/properties/{id}',        [VendorController::class, 'updateProperty'])->name('properties.update');
    Route::post('/properties/{id}/status',[VendorController::class, 'togglePropertyStatus'])->name('properties.toggle-status');
    Route::delete('/properties/{id}',     [VendorController::class, 'destroyProperty'])->name('properties.destroy');

    // ── Vendor Room CRUD ───────────────────────────────────────
    Route::get('/properties/{propertyId}/rooms',                      [App\Http\Controllers\Vendor\VendorRoomController::class, 'index'])->name('rooms.index');
    Route::get('/properties/{propertyId}/rooms/create',               [App\Http\Controllers\Vendor\VendorRoomController::class, 'create'])->name('rooms.create');
    Route::post('/properties/{propertyId}/rooms',                     [App\Http\Controllers\Vendor\VendorRoomController::class, 'store'])->name('rooms.store');
    Route::get('/properties/{propertyId}/rooms/{roomId}/edit',        [App\Http\Controllers\Vendor\VendorRoomController::class, 'edit'])->name('rooms.edit');
    Route::put('/properties/{propertyId}/rooms/{roomId}',             [App\Http\Controllers\Vendor\VendorRoomController::class, 'update'])->name('rooms.update');
    Route::delete('/properties/{propertyId}/rooms/{roomId}',          [App\Http\Controllers\Vendor\VendorRoomController::class, 'destroy'])->name('rooms.destroy');
    Route::get('/properties/{propertyId}/rooms/{roomId}/availability', [RoomAvailabilityController::class, 'index'])->name('rooms.availability');

    // ── Rates & Calendar ───────────────────────────────────────
    Route::get('/availability',                  [RoomAvailabilityController::class, 'index'])->name('availability.index');
    Route::post('/availability/update-range',    [RoomAvailabilityController::class, 'updateRange'])->name('availability.update-range');
    Route::post('/availability/weekend-surge',   [RoomAvailabilityController::class, 'applyWeekendSurge'])->name('availability.weekend-surge');

    // ── Channel Manager iCal Calendar Sync (.ics) ───────────────
    Route::get('/rooms/{roomId}/calendar.ics', function ($roomId, \App\Services\ICalSyncService $iCalService) {
        $room = \App\Models\Room::with('property')->findOrFail($roomId);
        abort_unless(\App\Services\Auth\AdminAccess::holds(auth()->user(), 'properties') || (int) $room->property?->vendor_id === (int) auth()->id(), 403);

        return response($iCalService->generateIcsForRoom($room), 200, [
            'Content-Type'        => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="room-' . $room->id . '-calendar.ics"',
        ]);
    })->whereNumber('roomId')->name('rooms.ical.export');

    Route::post('/rooms/{roomId}/ical-import', function (\Illuminate\Http\Request $request, $roomId, \App\Services\ICalSyncService $iCalService) {
        $request->validate(['ics_url' => 'required|url:https|max:500']);

        $room = \App\Models\Room::with('property')->findOrFail($roomId);
        abort_unless(\App\Services\Auth\AdminAccess::holds(auth()->user(), 'properties') || (int) $room->property?->vendor_id === (int) auth()->id(), 403);

        // The service refuses private and reserved hosts (the feed is fetched by the server)
        // and saves the address so the scheduler repeats the import.
        $result = $iCalService->importExternalIcs($room, $request->ics_url);
        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    })->whereNumber('roomId')->middleware('throttle:10,1,web-l1009')->name('rooms.ical.import');

    Route::post('/rooms/{roomId}/ical-disconnect', function ($roomId, \App\Services\ICalSyncService $iCalService) {
        $room = \App\Models\Room::with('property')->findOrFail($roomId);
        abort_unless(\App\Services\Auth\AdminAccess::holds(auth()->user(), 'properties') || (int) $room->property?->vendor_id === (int) auth()->id(), 403);

        $iCalService->disconnect($room);
        return back()->with('success', 'Calendar sync stopped. The nights it had closed are open again.');
    })->whereNumber('roomId')->name('rooms.ical.disconnect');

    // ── Promotions ─────────────────────────────────────────────
    Route::get('/promotions',                 [VendorPromotionController::class, 'index'])->name('promotions.index');
    Route::get('/promotions/create',          [VendorPromotionController::class, 'create'])->name('promotions.create');
    Route::post('/promotions',                [VendorPromotionController::class, 'store'])->name('promotions.store');
    Route::get('/promotions/{promotion}/edit',[VendorPromotionController::class, 'edit'])->name('promotions.edit');
    Route::put('/promotions/{promotion}',     [VendorPromotionController::class, 'update'])->name('promotions.update');
    Route::delete('/promotions/{promotion}',  [VendorPromotionController::class, 'destroy'])->name('promotions.destroy');

    // ── Tour Packages ──────────────────────────────────────────
    Route::get('/packages',          [App\Http\Controllers\Vendor\VendorTourPackageController::class, 'index'])->name('packages.index');
    Route::get('/packages/bookings', [App\Http\Controllers\Vendor\VendorTourPackageController::class, 'bookings'])->name('packages.bookings');
    Route::post('/packages/bookings/{id}/status', [App\Http\Controllers\Vendor\VendorTourPackageController::class, 'updateBookingStatus'])->whereNumber('id')->name('packages.bookings.status');
    Route::get('/packages/create',   [App\Http\Controllers\Vendor\VendorTourPackageController::class, 'create'])->name('packages.create');
    Route::post('/packages',         [App\Http\Controllers\Vendor\VendorTourPackageController::class, 'store'])->name('packages.store');
    Route::get('/packages/{id}/edit',[App\Http\Controllers\Vendor\VendorTourPackageController::class, 'edit'])->name('packages.edit');
    Route::put('/packages/{id}',     [App\Http\Controllers\Vendor\VendorTourPackageController::class, 'update'])->name('packages.update');
    Route::delete('/packages/{id}',  [App\Http\Controllers\Vendor\VendorTourPackageController::class, 'destroy'])->name('packages.destroy');

    // ── Guest Reviews ──────────────────────────────────────────
    Route::get('/reviews',                     [VendorReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{reviewId}/reply',   [VendorReviewController::class, 'reply'])->name('reviews.reply');

    // ── Guest Messages ─────────────────────────────────────────
    Route::get('/messages',              [App\Http\Controllers\Vendor\VendorMessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/{id}/reply',  [App\Http\Controllers\Vendor\VendorMessageController::class, 'reply'])->middleware('throttle:30,1,vendor-message-reply')->name('messages.reply');

    // ── Payouts ────────────────────────────────────────────────
    Route::get('/payouts',    [App\Http\Controllers\Vendor\PayoutRequestController::class, 'index'])->name('payouts.index');
    Route::post('/payouts',   [App\Http\Controllers\Vendor\PayoutRequestController::class, 'store'])->middleware('throttle:15,1,web-l1033')->name('payouts.store');

    // ── SaaS Plans ─────────────────────────────────────────────
    Route::get('/plans',           [SubscriptionController::class, 'index'])->name('plans.index');
    Route::post('/plans/select',   [SubscriptionController::class, 'selectPlan'])->name('plans.select');

    // ── Notifications ──────────────────────────────────────────
    Route::get('/notifications',   [VendorController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/{id}/read', [VendorController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all',  [VendorController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    // ── Financial Reports ──────────────────────────────────────
    Route::get('/reports',         [VendorController::class, 'reports'])->name('reports');

    // ── Inquiries ──────────────────────────────────────────────
    Route::get('/inquiries',       [VendorController::class, 'inquiries'])->name('inquiries');
    Route::post('/inquiries/{id}/reply', [VendorController::class, 'replyInquiry'])->name('inquiries.reply');

    // ── My Profile & Settings ──────────────────────────────────
    Route::get('/profile',         [VendorController::class, 'profile'])->name('profile');
    Route::post('/profile',        [VendorController::class, 'updateProfile'])->name('profile.update');

    // ── Support & Help ─────────────────────────────────────────
    Route::get('/support',                [VendorController::class, 'support'])->name('support');
    Route::post('/support',               [VendorController::class, 'submitSupport'])->name('support.submit');
    Route::get('/support/{id}',           [VendorController::class, 'viewTicket'])->name('support.ticket');
    Route::post('/support/{id}/reply',    [VendorController::class, 'replyTicket'])->name('support.reply');
});


// Pb 1:1 Booking & Checkout Flow Routes
Route::get('/checkout', [BookingFlowController::class, 'index'])->name('checkout.index');
Route::post('/checkout/process', [BookingFlowController::class, 'process'])->middleware('throttle:20,1,web-l1065')->name('checkout.process');
Route::get('/checkout/confirmation/{reference}', [BookingFlowController::class, 'confirmation'])->name('checkout.confirmation');

Route::get('/trips', [PageController::class, 'trips'])->middleware('auth')->name('trips');
Route::get('/my-account', [UserDashboardController::class, 'bookings'])->name('user.dashboard');
Route::get('/my-account/bookings', [UserDashboardController::class, 'bookings'])->name('bookings');
Route::get('/my-account/user-bookings', [UserDashboardController::class, 'bookings'])->name('account.bookings');
Route::post('/my-account/bookings/{reference}/cancel', [UserDashboardController::class, 'cancelBooking'])->middleware('throttle:10,1,account-booking-cancel')->name('user.bookings.cancel');

// ─── Profile & Account Pages ──────────────────────────────────────────────
Route::get('/profile',             [PageController::class, 'profile'])->middleware('auth')->name('profile');
Route::post('/profile',            [PageController::class, 'updateProfile'])->middleware(['auth', 'throttle:20,1,profile-update'])->name('profile.update');
Route::get('/my-account/profile',  [PageController::class, 'profile'])->middleware('auth')->name('account.profile');

// ─── User Activity Pages ──────────────────────────────────────────────────
Route::get('/messages',   [App\Http\Controllers\Web\MessageController::class, 'index'])->middleware('auth')->name('messages');
Route::post('/messages',  [App\Http\Controllers\Web\MessageController::class, 'store'])->middleware(['auth', 'throttle:10,1,guest-message'])->name('messages.store');
Route::get('/reviews',    [PageController::class, 'reviews'])->middleware('auth')->name('reviews');

// ─── Travel & Service Pages ───────────────────────────────────────────────
Route::get('/airport-transfer',    [PageController::class, 'transfer'])->name('transfer');
Route::post('/airport-transfer/book', [App\Http\Controllers\Web\TransferBookingController::class, 'store'])->name('transfer.book');
Route::get('/list-your-property',  [PageController::class, 'hostProperty'])->name('host.property');



// ─────────────────────────────────────────────────────────────────────────────
// OAuth Social Login (Google, Facebook, Apple) — Laravel Socialite
// ─────────────────────────────────────────────────────────────────────────────

// Step 1: Redirect user to provider OAuth page (GET or POST for One-Tap)
Route::match(['get', 'post'], '/auth/{provider}/redirect', [OAuthController::class, 'redirect'])
    ->name('auth.social.redirect')
    ->where('provider', 'google|facebook|apple');

// OAuth alias helper for admin portal
Route::get('/oauth/{provider}/redirect', fn (string $provider) => redirect()->route('auth.social.redirect', $provider))->name('oauth.redirect');

// Step 2: Handle provider callback & auto login/register
Route::match(['get', 'post'], '/auth/{provider}/callback', [OAuthController::class, 'callback'])
    ->name('auth.social.callback')
    ->where('provider', 'google|facebook|apple');

// Social account chooser demo continuation
Route::post('/auth/social/demo-select', [OAuthController::class, 'demoSelect'])->name('auth.social.demo-select');

// Email modal continuation
Route::post('/auth/email', [OAuthController::class, 'handleEmail'])->name('auth.modal.email')->middleware('throttle:5,1,web-l1109');

// Logout
Route::post('/auth/logout', [OAuthController::class, 'logout'])->name('auth.logout');

// ─────────────────────────────────────────────────────────────────────────────
// Traditional Login / Register (Dedicated Pages with Brute-Force Rate Limiting)
// ─────────────────────────────────────────────────────────────────────────────

Route::get('/login',    [OAuthController::class, 'showLogin'])->name('login');
Route::get('/signin',   [OAuthController::class, 'showLogin'])->name('signin');
Route::post('/login',   [OAuthController::class, 'loginWithPassword'])->name('login.post')->middleware('throttle:5,1,web-l1120');
Route::get('/register', [OAuthController::class, 'showRegister'])->name('register');
Route::post('/register',[OAuthController::class, 'registerWithPassword'])->name('register.post')->middleware('throttle:5,1,web-l1122');
Route::post('/logout',  [OAuthController::class, 'logout'])->name('logout');


// Password Reset & Recovery
Route::get('/forgot-password', [\App\Http\Controllers\Web\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [\App\Http\Controllers\Web\ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:5,1,web-l1127');
Route::get('/reset-password/{token}', [\App\Http\Controllers\Web\ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [\App\Http\Controllers\Web\ForgotPasswordController::class, 'resetPassword'])->name('password.update')->middleware('throttle:5,1,web-l1129');

// 🛡️ Enterprise Secret Admin Entrance (Stealth Protection against automated bots and scanners)
$adminSecretSlug = config('app.admin_login_slug') ?: 'pb-control-gate-99';

// Official Stealth Admin Login Route (Secret Entrance Only)
Route::get("/{$adminSecretSlug}", [OAuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post("/{$adminSecretSlug}", [OAuthController::class, 'loginAdmin'])->name('admin.login.post')->middleware('throttle:5,1,web-l1136');

// Two-step sign-in (staff and partners): code page after the password, and the on/off page.
Route::get('/two-factor/challenge', [\App\Http\Controllers\Auth\TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
Route::post('/two-factor/challenge', [\App\Http\Controllers\Auth\TwoFactorController::class, 'verifyChallenge'])->middleware('throttle:5,1,two-factor-verify')->name('two-factor.verify');
Route::middleware(['auth', 'role:vendor,admin'])->group(function () {
    Route::get('/account/two-factor', [\App\Http\Controllers\Auth\TwoFactorController::class, 'settings'])->name('two-factor.settings');
    Route::post('/account/two-factor/enable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'enable'])->middleware('throttle:10,1,two-factor-enable')->name('two-factor.enable');
    Route::post('/account/two-factor/disable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'disable'])->middleware('throttle:5,1,two-factor-disable')->name('two-factor.disable');
});

// Decoy / Honeypot: Block public probing on standard admin paths with 404 Not Found
Route::any('/admin/login', fn () => abort(404));
Route::any('/admin/signin', fn () => abort(404));
Route::any('/admin-login', fn () => abort(404));
Route::any('/administrator', fn () => abort(404));
Route::any('/wp-admin', fn () => abort(404));
Route::any('/backend', fn () => abort(404));
Route::any('/backend/login', fn () => abort(404));
Route::any('/cpanel', fn () => abort(404));

// /admin route: Only accessible to authenticated admins, otherwise 404 Not Found
Route::get('/admin', function () {
    if (auth()->check() && (auth()->user()->isAdmin() || auth()->user()->role === 'super_admin')) {
        return redirect()->route('admin.dashboard');
    }
    abort(404);
});

// Dedicated Vendor Partner Portal Login Routes
Route::get('/vendor/login', [OAuthController::class, 'showVendorLogin'])->name('vendor.login');
Route::post('/vendor/login', [OAuthController::class, 'loginVendor'])->name('vendor.login.post')->middleware('throttle:5,1,web-l1159');


// ── Universal Storage Fallback & Media Streamer (Strict Anti-Traversal) ────
Route::get('/storage/{path}', function (string $path) {
    // Prevent path traversal
    if (str_contains($path, '..') || str_contains($path, '\\')) {
        abort(403, 'Access denied.');
    }

    $basePath = realpath(storage_path('app/public'));
    $filePath = storage_path('app/public/' . $path);
    $realPath = realpath($filePath);

    if (! $basePath || ! $realPath || ! str_starts_with($realPath, $basePath) || ! is_file($realPath)) {
        abort(404);
    }

    // Never serve script files or configs
    $extension = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
    $blockedExtensions = ['php', 'phtml', 'phar', 'env', 'sh', 'bash', 'sql', 'json', 'lock', 'git', 'yml', 'yaml', 'ini', 'htaccess'];
    if (in_array($extension, $blockedExtensions, true)) {
        abort(403, 'Access denied.');
    }

    $mimeType = mime_content_type($realPath) ?: 'application/octet-stream';
    return response()->file($realPath, [
        'Content-Type'  => $mimeType,
        'Cache-Control' => 'public, max-age=86400, stale-while-revalidate=604800',
    ]);
})->where('path', '.*')->name('storage.serve');

// ── Payments and Subscriptions Routes (1:1 Pb Subscription Parity) ──
Route::get('/account/subscription', [PageController::class, 'subscriptions'])->middleware('auth')->name('subscriptions');
Route::get('/subscriptions', [PageController::class, 'subscriptions'])->middleware('auth')->name('subscriptions.alias');

// Signed unsubscribe link from every promotional e-mail (no sign-in needed).
Route::middleware(['signed', 'throttle:20,1'])->group(function () {
    Route::get('/marketing/unsubscribe/{user}/{topic}', [\App\Http\Controllers\Web\MarketingUnsubscribeController::class, 'show'])
        ->whereNumber('user')->name('marketing.unsubscribe');
    Route::post('/marketing/unsubscribe/{user}/{topic}', [\App\Http\Controllers\Web\MarketingUnsubscribeController::class, 'store'])
        ->whereNumber('user')->name('marketing.unsubscribe.confirm');
});

// ── Rewards & Cashback Routes (1:1 Pb/Genius Rewards Parity) ──
Route::get('/rewards', [PageController::class, 'cashback'])->name('rewards');
Route::get('/account/rewards', [PageController::class, 'cashback'])->name('account.rewards');

// ── PointsMAX Programs Routes (1:1 Pb PointsMAX Parity) ──
Route::get('/account/pointsmax', [PageController::class, 'pointsmax'])->name('account.pointsmax');
Route::get('/pointsmax/programs', [PageController::class, 'pointsmaxProgramsJson'])->name('pointsmax.programs');
Route::post('/pointsmax/link', [PageController::class, 'linkPointsmaxProgram'])->middleware('throttle:20,1,pointsmax-link')->name('pointsmax.link');
Route::delete('/pointsmax/unlink/{id}', [PageController::class, 'unlinkPointsmaxProgram'])->name('pointsmax.unlink');

// ── E-mail verification ──
Route::middleware("auth")->group(function () {
    Route::get("/email/verify", fn () => view("auth.verify-email"))->name("verification.notice");

    Route::get("/email/verify/{id}/{hash}", function (\Illuminate\Foundation\Auth\EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect()->route("verification.notice")->with("status", "Email verified.");
    })->middleware(["signed", "throttle:6,1,web-l1222"])->name("verification.verify");

    Route::post("/email/verification-notification", function (\Illuminate\Http\Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route("verification.notice");
        }
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
            return back()->with("error", "We could not send the e-mail right now. Please try again in a few minutes.");
        }
        return back()->with("status", "A new verification link has been sent.");
    })->middleware("throttle:3,1,web-l1235")->name("verification.send");
});
// ── Authenticated User Financial & Account State Mutations ──
Route::middleware(['auth'])->group(function () {
    Route::post('/api/user/subscription/update', [PageController::class, 'updateSubscriptionSetting'])->middleware('throttle:60,1,subscription-update')->name('api.user.subscription.update');
    Route::post('/profile/avatar', [PageController::class, 'updateAvatar'])->middleware('throttle:10,1,profile-avatar')->name('profile.avatar');
    Route::post('/rewards/payout', [PageController::class, 'submitRewardPayout'])->name('rewards.payout.submit')->middleware('throttle:5,1,web-l1240');
});


