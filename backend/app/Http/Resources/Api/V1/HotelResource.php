<?php

namespace App\Http\Resources\Api\V1;

use App\Domain\Hotel\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Hotel profile representation for the API. The `hotels` table uses a UUID
 * primary key (`id`) and has no separate uuid column, so `id` is the external
 * identifier returned as `uuid` (docs/database.md "Data conventions").
 *
 * @mixin Hotel
 */
class HotelResource extends JsonResource
{
    /**
     * Endpoints return the hotel object at the top level of the JSON body,
     * not under a `data` key.
     */
    public static $wrap = false;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->id,
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'address' => [
                'line1' => $this->address_line1,
                'line2' => $this->address_line2,
                'city' => $this->city,
                'state' => $this->state,
                'postal_code' => $this->postal_code,
                'country' => $this->country,
            ],
            'currency' => $this->currency,
            'timezone' => $this->timezone,
            'settings' => $this->settings,
        ];
    }
}
