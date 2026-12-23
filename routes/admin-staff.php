<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\Staff\MyWorkspaceController;
use App\Http\Controllers\Admin\Staff\StaffAccessController;
use App\Http\Controllers\Admin\Staff\StaffAttendanceController;
use App\Http\Controllers\Admin\Staff\StaffController;
use App\Http\Controllers\Admin\Staff\StaffDepartmentController;
use App\Http\Controllers\Admin\Staff\StaffDocumentController;
use App\Http\Controllers\Admin\Staff\StaffLeaveController;
use App\Http\Controllers\Admin\Staff\StaffPayrollController;
use App\Http\Controllers\Admin\Staff\StaffRoleController;
use Illuminate\Support\Facades\Route;

/*
| Staff & HR. Loaded inside the /admin group (prefix "admin", name "admin.").
| Which tick each route needs: config/admin-permissions.php, by route name.
*/

Route::prefix('staff')->name('staff.')->group(function () {
    Route::controller(StaffController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/create', 'create')->name('create');
        Route::get('/export', 'export')->name('export');
        Route::get('/{member}', 'show')->whereNumber('member')->name('show');
        Route::put('/{member}', 'update')->whereNumber('member')->name('update');
        Route::delete('/{member}', 'destroy')->whereNumber('member')->name('destroy');
        Route::get('/{member}/edit', 'edit')->whereNumber('member')->name('edit');
        Route::post('/{member}/offboard', 'offboard')->whereNumber('member')->name('offboard');
        Route::post('/{member}/rejoin', 'rejoin')->whereNumber('member')->name('rejoin');
        Route::post('/{member}/restore', 'restore')->whereNumber('member')->name('restore');
        Route::post('/{member}/login-as', 'loginAs')->whereNumber('member')->middleware('role:super_admin')->name('login-as');
    });

    Route::prefix('{member}/access')->whereNumber('member')->name('access.')->controller(StaffAccessController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::post('/login', 'give')->name('give');
        Route::post('/login/off', 'take')->name('take');
        Route::post('/password', 'password')->middleware('throttle:20,1,staff-password')->name('password');
        Route::post('/two-factor/reset', 'resetTwoFactor')->name('two-factor');
        Route::post('/sign-out', 'signOut')->name('sign-out');
    });

    Route::name('documents.')->controller(StaffDocumentController::class)->group(function () {
        Route::post('/{member}/documents', 'store')->whereNumber('member')->name('store');
        Route::get('/documents/{document}', 'show')->whereNumber('document')->name('show');
        Route::delete('/documents/{document}', 'destroy')->whereNumber('document')->name('destroy');
    });
});

Route::prefix('staff-roles')->name('staff-roles.')->controller(StaffRoleController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('/create', 'create')->name('create');
    Route::get('/{role}/edit', 'edit')->whereNumber('role')->name('edit');
    Route::put('/{role}', 'update')->whereNumber('role')->name('update');
    Route::delete('/{role}', 'destroy')->whereNumber('role')->name('destroy');
    Route::post('/{role}/duplicate', 'duplicate')->whereNumber('role')->name('duplicate');
    Route::post('/{role}/reset', 'reset')->whereNumber('role')->name('reset');
});

Route::prefix('staff-departments')->name('staff-departments.')->controller(StaffDepartmentController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::put('/{department}', 'update')->whereNumber('department')->name('update');
    Route::delete('/{department}', 'destroy')->whereNumber('department')->name('destroy');
});

Route::prefix('staff-attendance')->name('staff-attendance.')->controller(StaffAttendanceController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'save')->name('save');
    Route::get('/month', 'month')->name('month');
    Route::get('/export', 'export')->name('export');
});

Route::prefix('staff-leave')->name('staff-leave.')->controller(StaffLeaveController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::post('/{leave}/decide', 'decide')->whereNumber('leave')->name('decide');
    Route::post('/{leave}/cancel', 'cancel')->whereNumber('leave')->name('cancel');
    Route::post('/types', 'saveType')->name('types.store');
    Route::put('/types/{type}', 'saveType')->whereNumber('type')->name('types.update');
    Route::post('/holidays', 'storeHoliday')->name('holidays.store');
    Route::delete('/holidays/{holiday}', 'destroyHoliday')->whereNumber('holiday')->name('holidays.destroy');
});

Route::prefix('staff-payroll')->name('staff-payroll.')->controller(StaffPayrollController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/export', 'export')->name('export');
    Route::post('/generate', 'generate')->name('generate');
    Route::post('/advances', 'storeAdvance')->name('advances.store');
    Route::get('/{payslip}', 'show')->whereNumber('payslip')->name('show');
    Route::put('/{payslip}', 'update')->whereNumber('payslip')->name('update');
    Route::post('/{payslip}/approve', 'approve')->whereNumber('payslip')->name('approve');
    Route::post('/{payslip}/reopen', 'reopen')->whereNumber('payslip')->name('reopen');
    Route::post('/{payslip}/pay', 'pay')->whereNumber('payslip')->name('pay');
});

// Every staff member's own page: clock, leave, payslips, password. No tick needed.
Route::prefix('my')->name('my.')->controller(MyWorkspaceController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/check-in', 'checkIn')->name('check-in');
    Route::post('/check-out', 'checkOut')->name('check-out');
    Route::post('/leave', 'requestLeave')->name('leave.store');
    Route::post('/leave/{leave}/cancel', 'cancelLeave')->whereNumber('leave')->name('leave.cancel');
    Route::get('/payslips/{payslip}', 'payslip')->whereNumber('payslip')->name('payslip');
    Route::get('/password', 'password')->name('password');
    Route::put('/password', 'updatePassword')->middleware('throttle:10,1,staff-own-password')->name('password.update');
});
