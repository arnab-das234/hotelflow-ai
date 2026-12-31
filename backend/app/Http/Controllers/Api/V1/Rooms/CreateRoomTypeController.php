<?php

namespace App\Http\Controllers\Api\V1\Rooms;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Room\Models\RoomType;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Api\V1\Rooms\CreateRoomTypeRequest;
use App\Http\Resources\Api\V1\RoomTypeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateRoomTypeController extends Controller
{
    /**
     * Add a room category to the authenticated staff member's hotel
     * (FR-04 groundwork). The tenant scope comes from server state: the
     * category always lands in the caller's hotel, never in whatever the
     * request claims.
     */
    public function __invoke(CreateRoomTypeRequest $request, ResolveCurrentHotel $resolve): JsonResponse
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('create', RoomType::class);

        $data = $request->validated();

        // `is_active` is stamped explicitly so the response reflects the
        // server default even when the field is omitted from the payload.
        $roomType = new RoomType($data);
        $roomType->hotel_id = $hotel->id;
        $roomType->is_active = (bool) ($data['is_active'] ?? true);
        $roomType->save();

        return (new RoomTypeResource($roomType))->response()->setStatusCode(201);
    }
}
