<?php

use App\Http\Controllers\Api\Platform\ChannelController;
use App\Http\Controllers\Api\Platform\HotelAccessController;
use App\Http\Controllers\Api\Platform\HotelController;
use App\Http\Controllers\Api\V1\AmenityApiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CabApiController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FolioController;
use App\Http\Controllers\Api\V1\GuestController;
use App\Http\Controllers\Api\V1\HealthCheckController;
use App\Http\Controllers\Api\V1\HousekeepingController;
use App\Http\Controllers\Api\V1\HrmsApiController;
use App\Http\Controllers\Api\V1\InventoryApiController;
use App\Http\Controllers\Api\V1\PosBillingController;
use App\Http\Controllers\Api\V1\PricingController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\RoomController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthCheckController::class)->middleware('throttle:60,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // Prime Booking to PMS. Every request is signed; see VerifyPlatformRequest.
    Route::prefix('platform')->middleware(['throttle:platform', 'platform'])->group(function () {
        Route::get('/hotels', [HotelController::class, 'index']);
        Route::post('/hotels', [HotelController::class, 'store']);
        Route::prefix('/hotels/{hotel:code}')->group(function () {
            Route::get('/', [HotelController::class, 'show']);
            Route::patch('/', [HotelController::class, 'update']);
            Route::post('/archive', [HotelController::class, 'archive']);
            Route::post('/restore', [HotelController::class, 'restore']);
            Route::post('/support-login', [HotelController::class, 'supportLogin']);
            Route::post('/owner-password-link', [HotelController::class, 'ownerPasswordLink']);
            Route::put('/room-types', [HotelController::class, 'roomTypes']);
            Route::get('/access', [HotelAccessController::class, 'show']);
            Route::put('/roles', [HotelAccessController::class, 'saveRole']);
            Route::delete('/roles/{key}', [HotelAccessController::class, 'deleteRole']);
            Route::post('/users', [HotelAccessController::class, 'storeUser']);
            Route::patch('/users/{user}', [HotelAccessController::class, 'updateUser'])->whereNumber('user');
            Route::post('/users/{user}/password-link', [HotelAccessController::class, 'passwordLink'])->whereNumber('user');
            Route::get('/availability', [ChannelController::class, 'availability']);
            Route::post('/holds', [ChannelController::class, 'hold']);
            Route::delete('/holds/{token}', [ChannelController::class, 'releaseHold']);
            Route::put('/bookings/{reference}', [ChannelController::class, 'booking']);
        });
    });

    // Hotel staff, with a bearer token.
    Route::middleware(['auth:sanctum', 'tenant', 'throttle:api', 'activity'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->middleware('can:reports.view');

        Route::middleware('can:reservations.view')->group(function () {
            Route::get('/rooms', [RoomController::class, 'index']);
            Route::get('/room-types', [RoomController::class, 'roomTypes']);
            Route::get('/reservations', [ReservationController::class, 'index']);
            Route::get('/reservations/matrix', [ReservationController::class, 'matrix']);
            Route::get('/reservations/{id}', [ReservationController::class, 'show'])->whereNumber('id');
            Route::get('/pricing/dynamic-rate', PricingController::class);
        });
        Route::patch('/rooms/{id}/status', [RoomController::class, 'updateStatus'])->middleware('can:rooms.status');

        Route::middleware('can:reservations.manage')->group(function () {
            Route::post('/reservations', [ReservationController::class, 'store']);
            Route::patch('/reservations/{id}', [ReservationController::class, 'update']);
            Route::post('/reservations/{id}/room', [ReservationController::class, 'assignRoom']);
            Route::post('/reservations/{id}/check-in', [ReservationController::class, 'checkIn']);
            Route::post('/reservations/{id}/check-out', [ReservationController::class, 'checkOut']);
            Route::post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);
            Route::post('/reservations/{id}/no-show', [ReservationController::class, 'noShow']);
        });

        Route::get('/folios/{id}', [FolioController::class, 'show'])->middleware('can:billing.view');
        Route::middleware('can:billing.manage')->group(function () {
            Route::post('/folios/{id}/items', [FolioController::class, 'addItem']);
            Route::post('/folios/{id}/payments', [FolioController::class, 'recordPayment']);
            Route::post('/pos/charge-room', [PosBillingController::class, 'chargeRoom']);
        });

        Route::middleware('can:guests.view')->group(function () {
            Route::get('/guests', [GuestController::class, 'index']);
            Route::get('/guests/{id}', [GuestController::class, 'show']);
        });

        Route::get('/housekeeping/tasks', [HousekeepingController::class, 'tasks'])->middleware('can:housekeeping.view');
        Route::middleware('can:housekeeping.manage')->group(function () {
            Route::post('/housekeeping/tasks/{id}/assign', [HousekeepingController::class, 'assignTask']);
            Route::post('/housekeeping/tasks/{id}/complete', [HousekeepingController::class, 'completeTask']);
        });

        // Anyone on the staff can record their own time and ask for leave.
        Route::post('/hrms/attendance/clock-in', [HrmsApiController::class, 'clockIn']);
        Route::post('/hrms/attendance/clock-out', [HrmsApiController::class, 'clockOut']);
        Route::post('/hrms/leaves', [HrmsApiController::class, 'applyLeave']);
        Route::middleware('can:hrms.view')->group(function () {
            Route::get('/hrms/employees', [HrmsApiController::class, 'employees']);
            Route::get('/hrms/departments', [HrmsApiController::class, 'departments']);
            Route::get('/hrms/leaves', [HrmsApiController::class, 'leaves']);
        });

        Route::middleware('can:inventory.view')->group(function () {
            Route::get('/inventory/items', [InventoryApiController::class, 'items']);
            Route::get('/inventory/valuation', [InventoryApiController::class, 'valuation']);
        });
        Route::middleware('can:inventory.manage')->group(function () {
            Route::post('/inventory/purchase', [InventoryApiController::class, 'recordPurchase']);
            Route::post('/inventory/damage', [InventoryApiController::class, 'recordDamage']);
        });

        Route::get('/amenities/services', [AmenityApiController::class, 'services'])->middleware('can:amenities.view');
        Route::post('/amenities/book', [AmenityApiController::class, 'book'])->middleware('can:amenities.manage');

        Route::middleware('can:transport.view')->group(function () {
            Route::get('/cabs', [CabApiController::class, 'cabs']);
            Route::get('/cabs/bookings', [CabApiController::class, 'bookings']);
        });
        Route::post('/cabs/book', [CabApiController::class, 'book'])->middleware('can:transport.manage');
    });
});
