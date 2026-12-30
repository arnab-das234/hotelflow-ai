<?php

namespace App\Domain\Guest\Models;

use App\Domain\Hotel\Models\Hotel;
use App\Models\User;
use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A guest profile of one hotel (FR-02): the contact and identity data the
 * front desk registers before or during a stay. Stay-specific data
 * (occupants, folio, documents) lives in its own tables once those slices
 * are built; this model is the registry entry that returning-guest lookup
 * and later reservations refer to.
 */
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory, HasUuids;

    protected $table = 'guests';

    protected static function newFactory(): GuestFactory
    {
        return GuestFactory::new();
    }

    /**
     * `created_by` is intentionally not fillable: the controller stamps it
     * from the authenticated staff member, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'hotel_id',
        'full_name',
        'phone',
        'email',
        'whatsapp_number',
        'identity_document_type',
        'identity_document_reference',
        'whatsapp_consent',
        'whatsapp_consent_at',
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_consent' => 'boolean',
            'whatsapp_consent_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    /**
     * The staff member who registered this profile. The foreign key points
     * at the users external uuid column.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'uuid');
    }
}
