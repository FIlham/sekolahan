<?php

use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AttendanceSessionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClassroomController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\FeeTypeController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\StudentImportController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'role:admin,bendahara,guru,kepsek,ortu'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('me', [MeController::class, 'show']);
    Route::put('me/password', [MeController::class, 'updatePassword'])->middleware('throttle:5,1');

    Route::middleware('role:admin')->group(function () {
        Route::apiResource('users', UserController::class)->except('destroy')->middleware('abilities:users');
        Route::get('settings', [SettingController::class, 'show'])->middleware('abilities:settings');
        Route::put('settings', [SettingController::class, 'update'])->middleware('abilities:settings');

        Route::apiResource('academic-years', AcademicYearController::class)->except(['index', 'show'])
            ->middleware('abilities:reference');
        Route::apiResource('classrooms', ClassroomController::class)->except(['index', 'show'])
            ->middleware('abilities:reference');
        Route::post('classrooms/{classroom}/enrollments', [EnrollmentController::class, 'store'])
            ->middleware('abilities:reference');
        Route::apiResource('enrollments', EnrollmentController::class)->only(['update', 'destroy'])
            ->middleware('abilities:reference');
        Route::apiResource('students', StudentController::class)->only(['store', 'update'])
            ->middleware('abilities:students');
        Route::post('students/import', [StudentImportController::class, 'store'])->middleware('abilities:students');
    });

    Route::middleware(['role:admin,bendahara,kepsek,guru', 'abilities:reference'])->group(function () {
        Route::get('academic-years', [AcademicYearController::class, 'index']);
        Route::get('classrooms', [ClassroomController::class, 'index']);
    });

    Route::get('classrooms/{classroom}/enrollments', [EnrollmentController::class, 'index'])
        ->middleware(['role:admin,kepsek,guru', 'abilities:reference']);

    Route::apiResource('students', StudentController::class)->only(['index', 'show'])
        ->middleware(['role:admin,bendahara,kepsek', 'abilities:students']);

    Route::middleware(['module:attendance', 'role:admin,guru', 'abilities:attendance'])->group(function () {
        Route::put('classrooms/{classroom}/attendance', [AttendanceController::class, 'store']);
        Route::get('classrooms/{classroom}/attendance-recap', [AttendanceController::class, 'recap']);
        Route::get('classrooms/{classroom}/attendance-sessions', [AttendanceSessionController::class, 'index']);
        Route::get('attendance-sessions/{attendanceSession}', [AttendanceSessionController::class, 'show']);
    });

    Route::middleware('module:billing')->group(function () {
        Route::get('fee-types', [FeeTypeController::class, 'index'])
            ->middleware(['role:admin,bendahara,kepsek', 'abilities:billing']);

        Route::middleware('role:admin')->group(function () {
            Route::apiResource('fee-types', FeeTypeController::class)->only(['store', 'update', 'destroy'])
                ->middleware('abilities:billing');
        });

        Route::get('invoices', [InvoiceController::class, 'index'])
            ->middleware(['role:admin,bendahara,kepsek,ortu', 'abilities:billing']);

        Route::get('invoices/outstanding', [InvoiceController::class, 'outstanding'])
            ->middleware(['role:admin,bendahara,kepsek', 'abilities:billing']);

        Route::middleware(['role:admin,bendahara', 'abilities:billing'])->group(function () {
            Route::post('invoices/generate', [InvoiceController::class, 'generate']);
            Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store']);
            Route::post('payments/{payment}/void', [PaymentController::class, 'void']);
        });
    });

    Route::get('dashboard', DashboardController::class)->middleware(['role:admin,kepsek', 'abilities:dashboard']);
});
