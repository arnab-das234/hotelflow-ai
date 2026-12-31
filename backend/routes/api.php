<?php

use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Guests\CreateGuestController;
use App\Http\Controllers\Api\V1\Guests\ListGuestsController;
use App\Http\Controllers\Api\V1\Guests\ShowGuestController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Hotels\ShowCurrentHotelController;
use App\Http\Controllers\Api\V1\Hotels\UpdateCurrentHotelController;
use App\Http\Controllers\Api\V1\Reservations\CreateReservationController;
use App\Http\Controllers\Api\V1\Reservations\ListReservationsController;
use App\Http\Controllers\Api\V1\Reservations\ShowReservationController;
use App\Http\Controllers\Api\V1\Rooms\CreateRoomController;
use App\Http\Controllers\Api\V1\Rooms\CreateRoomTypeController;
use App\Http\Controllers\Api\V1\Rooms\ListRoomsController;
use App\Http\Controllers\Api\V1\Rooms\ListRoomTypesController;
use Illuminate\Support\Facades\Route;

// All routes here are served under /api/v1 (see bootstrap/app.php).
Route::get('health', HealthController::class);

Route::post('auth/login', LoginController::class)->middleware('throttle:auth');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('auth/me', MeController::class);
    Route::post('auth/logout', LogoutController::class);

    Route::get('hotels/current', ShowCurrentHotelController::class)->name('hotels.current');
    Route::patch('hotels/current', UpdateCurrentHotelController::class)->name('hotels.current.update');

    Route::get('guests', ListGuestsController::class)->name('guests.index');
    Route::post('guests', CreateGuestController::class)->name('guests.store');
    Route::get('guests/{guest}', ShowGuestController::class)->name('guests.show');

    Route::get('room-types', ListRoomTypesController::class)->name('room-types.index');
    Route::post('room-types', CreateRoomTypeController::class)->name('room-types.store');

    Route::get('rooms', ListRoomsController::class)->name('rooms.index');
    Route::post('rooms', CreateRoomController::class)->name('rooms.store');

    Route::get('reservations', ListReservationsController::class)->name('reservations.index');
    Route::post('reservations', CreateReservationController::class)->name('reservations.store');
    Route::get('reservations/{reservation}', ShowReservationController::class)->name('reservations.show');
});
