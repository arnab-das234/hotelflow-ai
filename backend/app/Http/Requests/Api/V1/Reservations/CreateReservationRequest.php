<?php

namespace App\Http\Requests\Api\V1\Reservations;

use App\Domain\Reservation\ReservationSource;
use App\Domain\Reservation\ReservationStatus;
use App\Domain\Room\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creation of a reservation (FR-04 groundwork). Both references must point
 * at records of the caller's hotel — an out-of-hotel guest or category is
 * an invalid selection (422), not a foreign-key surprise. The occupancy
 * rule (adults + children <= the category's max_occupancy) is a cross-field
 * check against the referenced category; checkout must be strictly after
 * check-in because a stay spans at least one night.
 *
 * The past-date rule uses the application's "today" (UTC), while the hotel
 * works in Asia/Kolkata (A-9); because Kolkata runs ahead of UTC, the rule
 * can only be more permissive than the hotel's own today, never stricter —
 * in the 00:00-05:30 IST window a hotel-yesterday date is still accepted.
 * Tightening that is left until date handling gets a hotel-timezone policy.
 *
 * `nightly_rate` may be omitted: the controller snapshots the category's
 * base_rate when it is not given. `source` and `status` are validated enum
 * inputs with server-side defaults (booking / confirmed), like the room
 * status on creation.
 *
 * Authorization is handled by the ReservationPolicy in the controller. For
 * a staff account without an assigned hotel the scoped rules are skipped so
 * that path renders as the controller's 403, not a validation error.
 */
class CreateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $hotelId = $this->user()?->hotel_id;

        return [
            'guest_id' => [
                'required',
                'uuid',
                ...($hotelId === null ? [] : [
                    Rule::exists('guests', 'id')->where('hotel_id', $hotelId),
                ]),
            ],
            'room_type_id' => [
                'required',
                'uuid',
                ...($hotelId === null ? [] : [
                    Rule::exists('room_types', 'id')->where('hotel_id', $hotelId),
                ]),
            ],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['required', 'integer', 'min:1', 'max:16'],
            'children' => ['sometimes', 'integer', 'min:0', 'max:16'],
            'source' => ['sometimes', Rule::enum(ReservationSource::class)],
            'status' => ['sometimes', Rule::enum(ReservationStatus::class)],
            'nightly_rate' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * The adults/children split must fit the referenced category. Runs only
     * when the references themselves validated — an unknown or out-of-hotel
     * category has no max_occupancy to check against.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['room_type_id', 'adults', 'children'])) {
                return;
            }

            $roomType = RoomType::query()->find($this->input('room_type_id'));

            if ($roomType === null) {
                return;
            }

            $total = (int) $this->input('adults') + (int) ($this->input('children') ?? 0);

            if ($total > $roomType->max_occupancy) {
                $validator->errors()->add('adults', $this->occupancyMessage($roomType->name, $roomType->max_occupancy, $total));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'check_out_date.after' => 'The check-out date must be after the check-in date: a stay spans at least one night.',
        ];
    }

    private function occupancyMessage(string $categoryName, int $maxOccupancy, int $total): string
    {
        return sprintf(
            '%d guest(s) exceed what the category "%s" sleeps (at most %d).',
            $total,
            $categoryName,
            $maxOccupancy,
        );
    }
}
