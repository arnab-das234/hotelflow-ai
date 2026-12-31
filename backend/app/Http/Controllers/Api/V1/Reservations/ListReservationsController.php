<?php

namespace App\Http\Controllers\Api\V1\Reservations;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\ReservationStatus;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\Api\V1\ReservationResource;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ListReservationsController extends Controller
{
    /**
     * Paginated reservations of the authenticated staff member's hotel
     * (FR-04 groundwork), soonest arrivals first. Query parameters:
     * `per_page` (1-100, default 15), `filter[status]` (a
     * App\Domain\Reservation\ReservationStatus value; unknown values are
     * ignored rather than erroring), `filter[guest]` and `filter[room_type]`
     * (uuids of the hotel; unknown uuids simply match nothing).
     */
    public function __invoke(Request $request, ResolveCurrentHotel $resolve): AnonymousResourceCollection
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('viewAny', Reservation::class);

        $reservations = Reservation::query()
            ->where('hotel_id', $hotel->id)
            // The list shows who booked what: the resource renders the guest
            // and category summaries, so load them once here (no N+1).
            ->with(['guest:id,hotel_id,full_name,phone', 'roomType:id,hotel_id,name,base_rate'])
            ->when($request->filled('filter.status'), function (Builder $query) use ($request): void {
                $status = ReservationStatus::tryFrom((string) $request->string('filter.status'));

                if ($status !== null) {
                    $query->where('status', $status->value);
                }
            })
            ->when($request->filled('filter.guest'), function (Builder $query) use ($request): void {
                $query->where('guest_id', (string) $request->string('filter.guest'));
            })
            ->when($request->filled('filter.room_type'), function (Builder $query) use ($request): void {
                $query->where('room_type_id', (string) $request->string('filter.room_type'));
            })
            // Soonest arrivals first; the second keys keep the order
            // deterministic without relying on created_at (two inserts can
            // share one microsecond — the Entry 6 lesson).
            ->orderBy('check_in_date')
            ->orderBy('guest_id')
            ->orderBy('id')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 100));

        return ReservationResource::collection($reservations);
    }
}
