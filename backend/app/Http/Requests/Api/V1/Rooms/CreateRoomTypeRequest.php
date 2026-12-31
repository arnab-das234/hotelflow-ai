<?php

namespace App\Http\Requests\Api\V1\Rooms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation of a room category (FR-04 groundwork). A category needs a name,
 * a capacity and a default nightly rate; the description is optional and
 * retirement (`is_active`) defaults to the server-side true. The category
 * name is unique per hotel — checked here for a friendly 422 and enforced
 * by the database unique index as the hard guarantee.
 *
 * Authorization is handled by the RoomTypePolicy in the controller. For a
 * staff account without an assigned hotel the scoped rules are skipped so
 * that path renders as the controller's 403, not a validation error.
 */
class CreateRoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $hotelId = $this->user()?->hotel_id;

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                ...($hotelId === null ? [] : [
                    Rule::unique('room_types', 'name')->where('hotel_id', $hotelId),
                ]),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            // Total guests the category sleeps; the adults/children split
            // belongs to the reservation flow, not the inventory.
            'max_occupancy' => ['required', 'integer', 'min:1', 'max:20'],
            // Nightly rack rate in the hotel currency: non-negative and
            // within numeric(14,2) (decision D-5), so the database never
            // rounds a request away.
            'base_rate' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
