<?php

namespace App\Http\Controllers\Api\V1\Reservations;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Reservation\Models\Reservation;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\Api\V1\ReservationResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ShowReservationController extends Controller
{
    /**
     * One reservation of the authenticated staff member's hotel (FR-04).
     * A reservation of another hotel renders as 404 — out-of-scope
     * identifiers do not reveal whether they exist — while a reservation of
     * the caller's hotel without the front-office capability renders 403.
     */
    public function __invoke(Request $request, ResolveCurrentHotel $resolve, Reservation $reservation): ReservationResource
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        if ($reservation->hotel_id !== $hotel->id) {
            throw new NotFoundHttpException('Reservation not found.');
        }

        Gate::authorize('view', $reservation);

        return new ReservationResource(
            $reservation->load(['guest:id,hotel_id,full_name,phone', 'roomType:id,hotel_id,name,base_rate']),
        );
    }
}
