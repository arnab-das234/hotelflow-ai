<?php

namespace App\Http\Resources\Api\V1;

use App\Domain\Guest\Models\Guest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Guest registry representation for the API (FR-02). The `guests` table uses
 * a UUID primary key (`id`), returned as `uuid` (docs/database.md "Data
 * conventions"). `created_by` stores the registering staff member's external
 * uuid and is returned as `created_by_uuid`.
 *
 * @mixin Guest
 */
class GuestResource extends JsonResource
{
    /**
     * Endpoints return the guest object at the top level of the JSON body,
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
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'whatsapp_number' => $this->whatsapp_number,
            'whatsapp_consent' => $this->whatsapp_consent,
            'identity_document_type' => $this->identity_document_type,
            'identity_document_reference' => $this->identity_document_reference,
            'created_by_uuid' => $this->created_by,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
