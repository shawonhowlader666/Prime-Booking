<?php

use App\Http\Controllers\Api\V1\PmsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Messages from Prime PMS (signed server-to-server, see App\Services\Pms\RequestSigner)
| Endpoint: /api/v1/pms ...
|--------------------------------------------------------------------------
*/

Route::prefix('pms')->middleware(['throttle:1200,1,api-pms', 'pms'])->group(function () {
    Route::post('/availability', [PmsController::class, 'availability']);
    Route::post('/booking-status', [PmsController::class, 'bookingStatus']);
});
