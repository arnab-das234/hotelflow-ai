<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Staff account representation for the API. The internal integer primary key
 * is never exposed; `uuid` is the external identifier (docs/CONVENTIONS.md).
 *
 * @mixin User
 */
class StaffResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role?->value,
            'is_active' => $this->is_active,
            'hotel' => $this->whenLoaded('hotel', fn () => new HotelResource($this->hotel)),
        ];
    }
}
