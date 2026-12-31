<?php

namespace App\Http\Resources\Api\V1;

use App\Domain\Room\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Room inventory representation for the API (FR-04 groundwork). The
 * `room_types` table uses a UUID primary key (`id`), returned as `uuid`
 * (docs/database.md "Data conventions").
 *
 * @mixin RoomType
 */
class RoomTypeResource extends JsonResource
{
    /**
     * Endpoints return the room type object at the top level of the JSON
     * body, not under a `data` key (decision D-8). Paginated list responses
     * keep the paginator's own `data` array.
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
            'name' => $this->name,
            'description' => $this->description,
            'max_occupancy' => $this->max_occupancy,
            // Exact decimal string ("4500.00"), never a float (decision D-5).
            'base_rate' => $this->base_rate,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
