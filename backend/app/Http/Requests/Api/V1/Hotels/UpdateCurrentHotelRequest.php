<?php

namespace App\Http\Requests\Api\V1\Hotels;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Partial update (PATCH) of the current hotel's profile. Every rule is
 * `sometimes` because PATCH carries only the changed fields; columns that the
 * database defines as NOT NULL stay required when they are sent.
 *
 * `settings` (jsonb) is deliberately not updatable here: it backs future
 * configurable features (tax profiles, service hours, payment methods) that
 * need their own validated settings endpoints rather than free-form JSON.
 *
 * Authorization is handled by the HotelPolicy in the controller after the
 * current hotel has been resolved, so both the "no hotel assigned" case and
 * the role check produce the same 403 path.
 */
class UpdateCurrentHotelRequest extends FormRequest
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
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'legal_name' => ['sometimes', 'required', 'string', 'max:255'],
            // Official GSTIN shape: two-digit state code followed by thirteen
            // uppercase alphanumeric characters (15 in total).
            'gstin' => ['sometimes', 'nullable', 'string', 'max:15', 'regex:/^\d{2}[A-Z0-9]{13}$/'],
            'address_line1' => ['sometimes', 'required', 'string', 'max:255'],
            'address_line2' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'required', 'string', 'max:255'],
            'state' => ['sometimes', 'required', 'string', 'max:255'],
            'postal_code' => ['sometimes', 'required', 'string', 'max:10'],
            'country' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'email' => ['sometimes', 'nullable', 'string', 'email', 'max:255'],
            'whatsapp_number' => ['sometimes', 'nullable', 'string', 'max:32'],
            'currency' => ['sometimes', 'required', 'string', 'size:3', 'uppercase'],
            'timezone' => ['sometimes', 'required', 'string', 'timezone'],
        ];
    }
}
