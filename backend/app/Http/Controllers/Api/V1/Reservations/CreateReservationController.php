<?php

namespace App\Http\Controllers\Api\V1\Reservations;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\ReservationSource;
use App\Domain\Reservation\ReservationStatus;
use App\Domain\Room\Models\RoomType;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Api\V1\Reservations\CreateReservationRequest;
use App\Http\Resources\Api\V1\ReservationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateReservationController extends Controller
{
    /**
     * Record a booking or walk-in in the authenticated staff member's hotel
     * (FR-04 groundwork). The tenant scope and the audit stamp both come
     * from server state: the reservation always lands in the caller's hotel
     * and records who created it, never what the request claims.
     *
     * Server-side stamps: `created_by` (the authenticated staff member),
     * `source` (booking) and `status` (confirmed) when omitted, and
     * `nightly_rate` — the category's base_rate is snapshotted when the
     * request does not carry an explicit rate, so a later change to the
     * category's rack rate can never re-price an existing reservation
     * (the folio must price exactly once, at what was agreed when booking).
     */
    public function __invoke(CreateReservationRequest $request, ResolveCurrentHotel $resolve): JsonResponse
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('create', Reservation::class);

        $data = $request->validated();

        $roomType = RoomType::query()->findOrFail($data['room_type_id']);

        $reservation = new Reservation([
            ...$data,
            'check_in_date' => $data['check_in_date'],
            'check_out_date' => $data['check_out_date'],
            'children' => $data['children'] ?? 0,
            'source' => $data['source'] ?? ReservationSource::Booking->value,
            'status' => $data['status'] ?? ReservationStatus::Confirmed->value,
            'nightly_rate' => $data['nightly_rate'] ?? $roomType->base_rate,
        ]);
        $reservation->hotel_id = $hotel->id;
        $reservation->created_by = $request->user()->uuid;
        $reservation->save();

        return (new ReservationResource($reservation->load(['guest:id,hotel_id,full_name,phone', 'roomType:id,hotel_id,name,base_rate'])))
            ->response()
            ->setStatusCode(201);
    }
}
