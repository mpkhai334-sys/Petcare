<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Ping test (Fase 1 DoD)
Route::get('/ping', fn () => response()->json(['message' => 'pong', 'app' => 'PetCare API']));

Route::prefix('v1')->group(function () {
    // Auth routes akan ditambahkan di Fase 3
});
