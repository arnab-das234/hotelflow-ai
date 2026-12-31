<?php

namespace App\Http\Resources\Api\V1;

use App\Domain\Room\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Room inventory representation for the API (FR-04 groundwork). The
 * `rooms` table uses a UUID primary key (`id`), returned as `uuid`
 * (docs/database.md "Data conventions"); the category reference is
 * returned as `room_type_uuid`.
 *
 * @mixin Room
 */
class RoomResource extends JsonResource
{
    /**
     * Endpoints return the room object at the top level of the JSON body,
     * not under a `data` key (decision D-8). Paginated list responses keep
     * the paginator's own `data` array.
     */
    public static $wrap = false;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->id,
            'hotel_uuid' => $this->hotel_id,
            'room_type_uuid' => $this->room_type_id,
            'room_number' => $this->room_number,
            'floor' => $this->floor,
            'status' => $this->status?->value,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
