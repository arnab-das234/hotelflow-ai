<?php

use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

// All routes here are served under /api/v1 (see bootstrap/app.php).
Route::get('health', HealthController::class);

Route::post('auth/login', LoginController::class)->middleware('throttle:auth');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('auth/me', MeController::class);
    Route::post('auth/logout', LogoutController::class);
});
