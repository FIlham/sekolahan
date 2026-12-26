<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'role:admin,bendahara,guru,kepsek,ortu'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('students', [StudentController::class, 'index'])->middleware('role:admin,bendahara,kepsek');
    Route::post('students', [StudentController::class, 'store'])->middleware('role:admin');

    Route::put('classrooms/{classroom}/attendance', [AttendanceController::class, 'store'])
        ->middleware(['module:attendance', 'role:admin,guru']);

    Route::middleware('module:billing')->group(function () {
        Route::get('invoices', [InvoiceController::class, 'index'])
            ->middleware('role:admin,bendahara,kepsek,ortu');

        Route::middleware('role:admin,bendahara')->group(function () {
            Route::post('invoices/generate', [InvoiceController::class, 'generate']);
            Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store']);
            Route::post('payments/{payment}/void', [PaymentController::class, 'void']);
        });
    });

    Route::get('dashboard', DashboardController::class)->middleware('role:admin,kepsek');
});
