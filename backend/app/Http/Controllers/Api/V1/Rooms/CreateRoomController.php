<?php

namespace App\Http\Controllers\Api\V1\Rooms;

use App\Application\Actions\Tenant\ResolveCurrentHotel;
use App\Domain\Room\Models\Room;
use App\Domain\Room\RoomStatus;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Api\V1\Rooms\CreateRoomRequest;
use App\Http\Resources\Api\V1\RoomResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateRoomController extends Controller
{
    /**
     * Add a physical room to the authenticated staff member's hotel
     * (FR-04 groundwork). The tenant scope comes from server state; the
     * category reference and the room-number uniqueness were validated
     * against the same hotel by the FormRequest.
     */
    public function __invoke(CreateRoomRequest $request, ResolveCurrentHotel $resolve): JsonResponse
    {
        $hotel = $resolve($request->user());

        if ($hotel === null) {
            throw new HttpException(403, 'Your staff account is not assigned to a hotel.');
        }

        Gate::authorize('create', Room::class);

        $data = $request->validated();

        // `status` is stamped explicitly so the response reflects the
        // server default (`available`) even when the field is omitted.
        $room = new Room($data);
        $room->hotel_id = $hotel->id;
        $room->status = $data['status'] ?? RoomStatus::Available;
        $room->save();

        return (new RoomResource($room))->response()->setStatusCode(201);
    }
}
