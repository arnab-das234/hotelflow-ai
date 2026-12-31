<?php

namespace App\Http\Requests\Api\V1\Rooms;

use App\Domain\Room\RoomStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation of a physical room (FR-04 groundwork). The category reference
 * must point at a room type of the caller's hotel — an out-of-hotel
 * category uuid is an invalid selection (422), not a foreign-key surprise.
 * The per-hotel uniqueness of the room number is checked here for a
 * friendly 422 and enforced by the database unique index as the hard
 * guarantee.
 *
 * Authorization is handled by the RoomPolicy in the controller. For a
 * staff account without an assigned hotel the scoped rules are skipped so
 * that path renders as the controller's 403, not a validation error.
 */
class CreateRoomRequest extends FormRequest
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
            'room_type_id' => [
                'required',
                'uuid',
                ...($hotelId === null ? [] : [
                    Rule::exists('room_types', 'id')->where('hotel_id', $hotelId),
                ]),
            ],
            'room_number' => [
                'required',
                'string',
                'max:16',
                ...($hotelId === null ? [] : [
                    Rule::unique('rooms', 'room_number')->where('hotel_id', $hotelId),
                ]),
            ],
            'floor' => ['nullable', 'string', 'max:32'],
            // Housekeeping/front-office state on creation; defaults to
            // `available` when omitted (stamped by the controller).
            'status' => ['sometimes', Rule::enum(RoomStatus::class)],
        ];
    }
}
