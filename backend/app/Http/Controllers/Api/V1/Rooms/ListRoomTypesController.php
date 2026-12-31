<?php

namespace App\Http\Controllers\Api\V1\Rooms;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Room\Models\RoomType;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\Api\V1\RoomTypeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ListRoomTypesController extends Controller
{
    /**
     * Paginated room categories of the authenticated staff member's hotel
     * (FR-04 groundwork). A token without an assigned hotel is an
     * authorization failure, not a lookup miss, so it renders as 403.
     */
    public function __invoke(Request $request, ResolveCurrentHotel $resolve): AnonymousResourceCollection
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('viewAny', RoomType::class);

        $roomTypes = RoomType::query()
            ->where('hotel_id', $hotel->id)
            ->latest()
            ->paginate(min(max((int) $request->query('per_page', 15), 1), 100));

        return RoomTypeResource::collection($roomTypes);
    }
}
