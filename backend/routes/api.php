<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Ping test (Fase 1 DoD)
Route::get('/ping', fn () => response()->json(['message' => 'pong', 'app' => 'PetCare API']));

Route::prefix('v1')->group(function () {
    // Auth routes (Fase 3) - Rate limited 10x per menit untuk proteksi brute force
    Route::post('auth/login', [AuthController::class, 'login'])->name('login')->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
    });
});
