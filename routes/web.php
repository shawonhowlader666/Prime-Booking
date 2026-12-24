<?php

use App\Http\Controllers\Web\AdminUserController;
use App\Http\Controllers\Web\AmenityController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CabController;
use App\Http\Controllers\Web\CommunicationController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\FinancialBillingController;
use App\Http\Controllers\Web\GuestController;
use App\Http\Controllers\Web\HousekeepingController;
use App\Http\Controllers\Web\HrmsController;
use App\Http\Controllers\Web\InventoryController;
use App\Http\Controllers\Web\ListController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\ReservationController;
use App\Http\Controllers\Web\RoomController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\StaffCareController;
use App\Http\Controllers\Web\SubscriptionController;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

/*
 | Hotel accounts are opened by Prime Booking, so there is no sign-up here.
 | "tenant" keeps every query inside the person's hotel; "can" checks role and module.
 */

Route::post('/language', function (Request $request) {
    $data = $request->validate(['locale' => ['required', Rule::in(SetLocale::LOCALES)]]);

    return back()->withCookie(cookie()->forever('pms_locale', $data['locale']));
})->name('language');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:login')->name('password.email');
});
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:login')->name('password.update');
Route::get('/support/{token}', [AuthController::class, 'showSupportLogin'])->name('support.enter');
Route::post('/support/{token}', [AuthController::class, 'supportLogin'])->middleware('throttle:20,1')->name('support.login');

Route::middleware(['auth', 'tenant', 'activity'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->middleware('can:dashboard.view')->name('dashboard');
    Route::get('/search', [DashboardController::class, 'search'])->name('search');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/subscription', [SubscriptionController::class, 'show'])->name('subscription.show');

    // Front desk
    Route::middleware('can:reservations.view')->group(function () {
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations');
        Route::get('/front-desk', [ReservationController::class, 'desk'])->name('desk');
        Route::get('/booking-board', [ReservationController::class, 'board'])->name('matrix');
        Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->whereNumber('reservation')->name('reservations.show');
        Route::get('/room-status', [RoomController::class, 'status'])->name('rooms.status');
    });
    Route::middleware('can:reservations.manage')->group(function () {
        Route::get('/reservations/new', [ReservationController::class, 'create'])->name('reservations.create');
        Route::get('/reservations/quote', [ReservationController::class, 'quote'])->name('reservations.quote');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::prefix('/reservations/{reservation}')->name('reservations.')->group(function () {
            Route::put('/', [ReservationController::class, 'update'])->name('update');
            Route::post('/room', [ReservationController::class, 'assignRoom'])->name('room');
            Route::post('/check-in', [ReservationController::class, 'checkIn'])->name('checkin');
            Route::post('/check-out', [ReservationController::class, 'checkOut'])->name('checkout');
            Route::post('/cancel', [ReservationController::class, 'cancel'])->name('cancel');
            Route::post('/no-show', [ReservationController::class, 'noShow'])->name('noshow');
        });
    });
    Route::middleware('can:billing.manage')->group(function () {
        Route::post('/reservations/{reservation}/charges', [ReservationController::class, 'charge'])->name('reservations.charge');
        Route::post('/reservations/{reservation}/payments', [ReservationController::class, 'pay'])->name('reservations.pay');
        // Giving money back needs a manager or accountant, like check-out with due.
        Route::post('/reservations/{reservation}/refunds', [ReservationController::class, 'refund'])->middleware('can:reports.view')->name('reservations.refund');
    });
    Route::get('/guests', [GuestController::class, 'index'])->middleware('can:guests.view')->name('guests');
    Route::get('/guests/{guest}', [GuestController::class, 'show'])->middleware('can:guests.view')->name('guests.show');
    Route::put('/guests/{guest}', [GuestController::class, 'update'])->middleware('can:reservations.manage')->name('guests.update');

    // Rooms
    Route::post('/rooms/{room}/status', [RoomController::class, 'setStatus'])->middleware('can:rooms.status')->name('rooms.set-status');
    Route::middleware('can:rooms.setup')->group(function () {
        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms');
        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
        Route::get('/room-types', [RoomController::class, 'types'])->name('room-types');
        Route::post('/room-types', [RoomController::class, 'storeType'])->name('room-types.store');
        Route::put('/room-types/{roomType}', [RoomController::class, 'updateType'])->name('room-types.update');
        Route::post('/rates', [RoomController::class, 'storeRate'])->name('rates.store');
        Route::delete('/rates/{ratePlan}', [RoomController::class, 'destroyRate'])->name('rates.destroy');
        Route::get('/floors', [RoomController::class, 'floors'])->name('floors');
        Route::post('/floors', [RoomController::class, 'storeFloor'])->name('floors.store');
        Route::get('/room-photos', [RoomController::class, 'images'])->name('room-photos');
        Route::post('/room-photos', [RoomController::class, 'storeImage'])->name('room-photos.store');
        Route::delete('/room-photos/{roomImage}', [RoomController::class, 'destroyImage'])->name('room-photos.destroy');
    });

    // Small lists; each one checks its own permission.
    Route::prefix('/lists/{list}')->where(['list' => ListController::LISTS])->name('lists.')->group(function () {
        Route::get('/', [ListController::class, 'index'])->name('index');
        Route::post('/', [ListController::class, 'store'])->name('store');
        Route::put('/{id}', [ListController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [ListController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    // Money
    Route::middleware('can:billing.view')->group(function () {
        Route::get('/payments', [FinancialBillingController::class, 'transactions'])->name('transactions');
        Route::get('/bills/{id}', [FinancialBillingController::class, 'folioInvoice'])->whereNumber('id')->name('folio.invoice');
    });
    Route::get('/reports/bookings', [FinancialBillingController::class, 'bookingReport'])->middleware('can:reports.view')->name('reports.booking');

    Route::prefix('/housekeeping')->name('housekeeping.')->group(function () {
        Route::middleware('can:housekeeping.view')->group(function () {
            Route::get('/', [HousekeepingController::class, 'roomCleaning'])->name('cleaning');
            Route::get('/rooms/{room}', [HousekeepingController::class, 'room'])->name('room');
        });
        Route::middleware('can:housekeeping.manage')->group(function () {
            Route::get('/assign', [HousekeepingController::class, 'assignRoom'])->name('assign');
            Route::post('/assign', [HousekeepingController::class, 'storeAssignment'])->name('assign.store');
            Route::post('/complete/{id}', [HousekeepingController::class, 'completeCleaning'])->name('complete');
            Route::get('/qr-codes', [HousekeepingController::class, 'qrList'])->name('qrlist');
            Route::get('/report', [HousekeepingController::class, 'report'])->name('report');
        });
    });

    Route::prefix('/stock')->name('inventory.')->group(function () {
        Route::middleware('can:inventory.view')->group(function () {
            Route::get('/', [InventoryController::class, 'items'])->name('items');
            Route::get('/suppliers', [InventoryController::class, 'suppliers'])->name('suppliers');
            Route::get('/damaged', [InventoryController::class, 'destroyedList'])->name('destroyed');
            Route::get('/report', [InventoryController::class, 'stockReport'])->name('reports.stock');
            Route::get('/purchases', [InventoryController::class, 'purchaseReport'])->name('reports.purchase');
        });
        Route::middleware('can:inventory.manage')->group(function () {
            Route::post('/', [InventoryController::class, 'storeItem'])->name('items.store');
            Route::post('/purchase', [InventoryController::class, 'purchaseStock'])->name('purchase');
            Route::post('/issue', [InventoryController::class, 'issue'])->name('issue');
            Route::post('/damage', [InventoryController::class, 'recordDamage'])->name('damage');
            Route::post('/suppliers', [InventoryController::class, 'storeSupplier'])->name('suppliers.store');
        });
    });

    Route::get('/services', [AmenityController::class, 'index'])->middleware('can:amenities.view')->name('amenities');
    Route::middleware('can:amenities.manage')->group(function () {
        Route::get('/services/setup', [AmenityController::class, 'settings'])->name('amenities.settings');
        Route::post('/services/setup', [AmenityController::class, 'storeService'])->name('amenities.services.store');
        Route::post('/services/setup/{id}/toggle', [AmenityController::class, 'toggleService'])->name('amenities.services.toggle');
        Route::post('/services/book', [AmenityController::class, 'bookService'])->name('amenities.book');
    });

    Route::middleware('can:transport.view')->group(function () {
        Route::get('/cabs', [CabController::class, 'index'])->name('cabs.index');
        Route::get('/trips', [CabController::class, 'bookings'])->name('cabs.bookings');
    });
    Route::middleware('can:transport.manage')->group(function () {
        Route::post('/cabs', [CabController::class, 'store'])->name('cabs.store');
        Route::put('/cabs/{id}', [CabController::class, 'update'])->name('cabs.update');
        Route::delete('/cabs/{id}', [CabController::class, 'destroy'])->name('cabs.destroy');
        Route::post('/trips', [CabController::class, 'storeBooking'])->name('cabs.bookings.store');
    });

    Route::prefix('/hr')->name('hrms.')->group(function () {
        Route::middleware('can:hrms.view')->group(function () {
            Route::get('/', [StaffCareController::class, 'dashboard'])->name('dashboard');
            Route::get('/employees', [HrmsController::class, 'employees'])->name('employees');
            Route::get('/departments', [HrmsController::class, 'departments'])->name('departments');
            Route::get('/attendance', [HrmsController::class, 'attendance'])->name('attendance');
            Route::get('/shifts', [HrmsController::class, 'shifts'])->name('shifts');
            Route::get('/roster', [HrmsController::class, 'roster'])->name('roster');
            Route::get('/leave', [HrmsController::class, 'leaves'])->name('leaves');
        });
        Route::middleware('can:hrms.manage')->group(function () {
            Route::get('/appraisals', [StaffCareController::class, 'appraisals'])->name('appraisals');
            Route::post('/appraisals', [StaffCareController::class, 'storeAppraisal'])->name('appraisals.store');
            Route::get('/employees/new', [HrmsController::class, 'createEmployee'])->name('employees.add');
            Route::post('/employees', [HrmsController::class, 'storeEmployee'])->name('employees.store');
            Route::get('/employees/{id}/edit', [HrmsController::class, 'editEmployee'])->name('employees.edit');
            Route::put('/employees/{id}', [HrmsController::class, 'updateEmployee'])->name('employees.update');
            Route::post('/departments', [HrmsController::class, 'storeDepartment'])->name('departments.store');
            Route::post('/attendance', [HrmsController::class, 'recordAttendance'])->name('attendance.record');
            Route::post('/shifts', [HrmsController::class, 'storeShift'])->name('shifts.store');
            Route::post('/roster', [HrmsController::class, 'assignRoster'])->name('roster.assign');
            Route::post('/leave', [HrmsController::class, 'storeLeave'])->name('leaves.store');
            Route::post('/leave/{id}/status', [HrmsController::class, 'updateLeaveStatus'])->name('leaves.status');
        });
        Route::middleware('can:payroll.manage')->group(function () {
            Route::get('/payroll', [HrmsController::class, 'payrolls'])->name('payroll');
            Route::post('/payroll', [HrmsController::class, 'generatePayroll'])->name('payroll.generate');
            Route::put('/payroll/{payroll}', [HrmsController::class, 'updatePayroll'])->name('payroll.update');
            Route::post('/payroll/{payroll}/pay', [HrmsController::class, 'payPayroll'])->name('payroll.pay');
            Route::get('/payroll/report', [HrmsController::class, 'payrollReport'])->name('payroll.report');
            Route::get('/loans', [StaffCareController::class, 'loans'])->name('loans');
            Route::post('/loans', [StaffCareController::class, 'storeLoan'])->name('loans.store');
            Route::post('/loans/{loan}/repay', [StaffCareController::class, 'repayLoan'])->name('loans.repay');
            Route::get('/payslips/{id}', [HrmsController::class, 'payslip'])->name('payroll.payslip');
        });
    });

    Route::middleware('can:communication.use')->group(function () {
        Route::get('/calendar', [CommunicationController::class, 'calendar'])->name('calendar');
        Route::post('/calendar', [CommunicationController::class, 'createCalendarEvent'])->name('calendar.store');
        Route::delete('/calendar/{event}', [CommunicationController::class, 'destroyCalendarEvent'])->name('calendar.destroy');
        Route::get('/inbox', [CommunicationController::class, 'inbox'])->name('inbox');
        Route::post('/inbox', [CommunicationController::class, 'sendEmail'])->name('inbox.send');
        Route::post('/inbox/{id}/trash', [CommunicationController::class, 'trashEmail'])->name('inbox.trash');
        Route::get('/chat', [CommunicationController::class, 'chat'])->name('chat');
        Route::post('/chat', [CommunicationController::class, 'sendChatMessage'])->name('chat.send');
    });

    // Hotel administration
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.hotel');
        Route::post('/settings', [SettingsController::class, 'save'])->name('settings.hotel.save');
        Route::get('/activity', [SettingsController::class, 'activity'])->name('activity');
    });
    Route::get('/prime-booking', [SettingsController::class, 'sync'])->middleware('can:sync.view')->name('sync-hub');
    Route::post('/prime-booking', [SettingsController::class, 'syncNow'])->middleware('can:sync.view')->name('sync-hub.now');

    Route::prefix('/staff')->name('admin.')->middleware('can:staff.manage')->group(function () {
        Route::get('/', [AdminUserController::class, 'index'])->name('users');
        Route::post('/', [AdminUserController::class, 'store'])->name('user.store');
        Route::post('/role', [AdminUserController::class, 'saveRoleAssign'])->name('role.assign');
        Route::post('/{id}/toggle', [AdminUserController::class, 'toggleStatus'])->whereNumber('id')->name('user.toggle');
        Route::delete('/{id}', [AdminUserController::class, 'destroy'])->whereNumber('id')->name('user.delete');
        Route::get('/permissions', [AdminUserController::class, 'rolePermission'])->name('role.permission');
        Route::post('/permissions', [AdminUserController::class, 'saveRolePermission'])->name('role.permission.save');
        Route::post('/roles', [AdminUserController::class, 'createRole'])->name('role.create');
        Route::delete('/roles/{key}', [AdminUserController::class, 'destroyRole'])->name('role.destroy');
    });
});
