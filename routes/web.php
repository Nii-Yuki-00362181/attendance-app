<?php

use App\Http\Controllers\Admin\ApplicationApprovalController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceDetailController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::redirect('/', '/attendance');

Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthenticatedSessionController::class, 'create']);
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
    });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/attendance/list', [AdminAttendanceController::class, 'index']);
        Route::get('/attendance/{id}', [AttendanceDetailController::class, 'show'])->whereNumber('id');
        Route::get('/attendance/staff/{id}', [StaffController::class, 'attendance'])->whereNumber('id');
        Route::get('/staff/list', [StaffController::class, 'index']);
    });
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/stamp_correction_request/approve/{attendance_correct_request_id}', [ApplicationApprovalController::class, 'show'])
        ->whereNumber('attendance_correct_request_id');
    Route::post('/stamp_correction_request/approve/{attendance_correct_request_id}', [ApplicationApprovalController::class, 'approve'])
        ->whereNumber('attendance_correct_request_id');
    Route::post('/export', [StaffController::class, 'export']);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::middleware('general')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::post('/attendance', [AttendanceController::class, 'store']);
        Route::get('/attendance/list', [AttendanceController::class, 'list']);
        Route::get('/attendance/report', [ReportController::class, 'index']);
        Route::get('/application/{id}', [ApplicationController::class, 'show'])->whereNumber('id');
    });

    Route::get('/attendance/{id}', [AttendanceDetailController::class, 'show'])->whereNumber('id');
    Route::get('/attendance/detail/{id}', [AttendanceDetailController::class, 'show'])->whereNumber('id');
    Route::post('/attendance/{id}', [AttendanceDetailController::class, 'update'])->whereNumber('id');
    Route::get('/stamp_correction_request/list', [ApplicationController::class, 'index']);
});
