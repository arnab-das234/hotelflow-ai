<?php

namespace App\Http\Controllers\Api\V1\Rooms;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Room\Models\Room;
use App\Domain\Room\RoomStatus;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\Api\V1\RoomResource;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ListRoomsController extends Controller
{
    /**
     * Paginated physical rooms of the authenticated staff member's hotel
     * (FR-04 groundwork), ordered by room label. Query parameters:
     * `per_page` (1-100, default 15), `filter[status]` (a RoomStatus value;
     * unknown values are ignored rather than erroring) and
     * `filter[room_type]` (a category uuid of the hotel).
     */
    public function __invoke(Request $request, ResolveCurrentHotel $resolve): AnonymousResourceCollection
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('viewAny', Room::class);

        $rooms = Room::query()
            ->where('hotel_id', $hotel->id)
            ->when($request->filled('filter.status'), function (Builder $query) use ($request): void {
                $status = RoomStatus::tryFrom((string) $request->string('filter.status'));

                if ($status !== null) {
                    $query->where('status', $status->value);
                }
            })
            ->when($request->filled('filter.room_type'), function (Builder $query) use ($request): void {
                $query->where('room_type_id', (string) $request->string('filter.room_type'));
            })
            ->orderBy('room_number')
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 100));

        return RoomResource::collection($rooms);
    }
}
