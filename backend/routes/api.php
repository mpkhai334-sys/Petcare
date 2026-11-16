<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Ping test (Fase 1 DoD)
Route::get('/ping', fn () => response()->json(['message' => 'pong', 'app' => 'PetCare API']));

Route::prefix('v1')->group(function () {
    // Auth routes (Fase 3)
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
    });
});
