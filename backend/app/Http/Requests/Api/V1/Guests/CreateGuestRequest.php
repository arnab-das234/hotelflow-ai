<?php

namespace App\Http\Requests\Api\V1\Guests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Creation of a guest profile (FR-02). The phone number is the identity
 * anchor of the registry (returning-guest lookup, later the verified
 * WhatsApp contact), so it is required and lightly shape-checked; everything
 * else the front desk may not know yet at registration time and stays
 * nullable.
 *
 * Identity-document fields are independent and optional: the full
 * capture-OCR-verify flow (FR-03) comes later, and the accepted document
 * types are a product-owner configuration decision (docs/prd.md "must be
 * confirmed"), so no enum exists yet.
 *
 * Authorization is handled by the GuestPolicy in the controller, so the
 * "no hotel assigned" case and the role check produce the same 403 path.
 */
class CreateGuestRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'max:255'],
            // Starts with a digit or a plus sign, then digits, spaces and the
            // usual separators; a loose shape check, not a phone-format
            // validator — front desks store numbers in mixed formats.
            'phone' => ['required', 'string', 'max:32', 'regex:/^[+\d][\d\s\-()]{2,31}$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'whatsapp_number' => ['nullable', 'string', 'max:32'],
            'identity_document_type' => ['nullable', 'string', 'max:32'],
            'identity_document_reference' => ['nullable', 'string', 'max:64'],
            'whatsapp_consent' => ['sometimes', 'boolean'],
        ];
    }
}
