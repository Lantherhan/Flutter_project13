<?php

use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\SlotController;
use App\Http\Middleware\RequireHttps;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireHttps::class)->group(function () {
    Route::get('/health', HealthController::class);
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        Route::get('/slots', [SlotController::class, 'index']);
        Route::get('/consultations', [ConsultationController::class, 'index']);
        Route::post('/consultations/{consultation}/cancel', [ConsultationController::class, 'cancel']);

        Route::middleware(RequireRole::class . ':student')->group(function () {
            Route::post('/slots/{slot}/book', [SlotController::class, 'book']);
            Route::post('/slots/{slot}/waitlist', [SlotController::class, 'waitlist']);
            Route::post('/consultations/{consultation}/reschedule', [ConsultationController::class, 'reschedule']);
        });

        Route::middleware(RequireRole::class . ':faculty')->group(function () {
            Route::post('/slots', [SlotController::class, 'store']);
            Route::post('/consultations/{consultation}/confirm', [ConsultationController::class, 'confirm']);
            Route::post('/consultations/{consultation}/complete', [ConsultationController::class, 'complete']);
            Route::get('/attention', [ConsultationController::class, 'attention']);
        });
    });
});
