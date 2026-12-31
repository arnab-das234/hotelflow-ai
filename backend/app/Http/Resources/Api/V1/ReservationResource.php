<?php

namespace App\Http\Resources\Api\V1;

use App\Domain\Reservation\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Reservation representation for the API (FR-04 groundwork). The
 * `reservations` table uses a UUID primary key (`id`), returned as `uuid`
 * (docs/database.md "Data conventions"); references follow the same rule
 * (`guest_uuid`, `room_type_uuid`, `created_by_uuid`).
 *
 * When the guest and category summaries are loaded (list and show always
 * load them), they are rendered inline so the front desk sees who booked
 * what without extra round-trips; money stays the exact decimal string
 * (decision D-5).
 *
 * @mixin Reservation
 */
class ReservationResource extends JsonResource
{
    /**
     * Endpoints return the reservation object at the top level of the JSON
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
            'guest_uuid' => $this->guest_id,
            'room_type_uuid' => $this->room_type_id,
            'check_in_date' => $this->check_in_date?->toDateString(),
            'check_out_date' => $this->check_out_date?->toDateString(),
            'nights' => $this->nights(),
            'adults' => $this->adults,
            'children' => $this->children,
            'source' => $this->source?->value,
            'status' => $this->status?->value,
            'nightly_rate' => $this->nightly_rate,
            'notes' => $this->notes,
            'created_by_uuid' => $this->created_by,
            'guest' => $this->whenLoaded('guest', fn (): array => [
                'uuid' => $this->guest->id,
                'full_name' => $this->guest->full_name,
                'phone' => $this->guest->phone,
            ]),
            'room_type' => $this->whenLoaded('roomType', fn (): array => [
                'uuid' => $this->roomType->id,
                'name' => $this->roomType->name,
                'base_rate' => $this->roomType->base_rate,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
