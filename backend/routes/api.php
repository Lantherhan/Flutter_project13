<?php

use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\SlotController;
use App\Http\Middleware\DemoUser;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['status' => 'ok']);

// DEMO ONLY (Week 13): lets the Flutter app pick a user. Remove in Week 14 when real login exists.
Route::get('/demo-users', fn () => User::select('id', 'name', 'role')->orderBy('id')->get());

// Any signed-in role
Route::middleware(DemoUser::class)->group(function () {
    Route::get('/slots', [SlotController::class, 'index']);
    Route::get('/consultations', [ConsultationController::class, 'index']);
    Route::post('/consultations/{consultation}/cancel', [ConsultationController::class, 'cancel']);
});

Route::middleware(DemoUser::class . ':student')->group(function () {
    Route::post('/slots/{slot}/book', [SlotController::class, 'book']);
    Route::post('/slots/{slot}/waitlist', [SlotController::class, 'waitlist']);
    Route::post('/consultations/{consultation}/reschedule', [ConsultationController::class, 'reschedule']);
});

Route::middleware(DemoUser::class . ':faculty')->group(function () {
    Route::post('/slots', [SlotController::class, 'store']);
    Route::post('/consultations/{consultation}/confirm', [ConsultationController::class, 'confirm']);
    Route::post('/consultations/{consultation}/complete', [ConsultationController::class, 'complete']);
});

Route::middleware(DemoUser::class . ':staff')->group(function () {
    Route::get('/attention', [ConsultationController::class, 'attention']);
});
