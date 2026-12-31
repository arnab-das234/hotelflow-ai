<?php

namespace App\Domain\Reservation\Models;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Domain\Reservation\ReservationSource;
use App\Domain\Reservation\ReservationStatus;
use App\Domain\Room\Models\RoomType;
use App\Models\User;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reservation (FR-04 groundwork): the front desk's record that a guest of
 * the hotel booked a room category for a stay window. The reservation
 * references the category, never the physical room — allocation happens at
 * check-in (stay module), so the booking stays valid while rooms move
 * between categories.
 *
 * `created_by` is intentionally not fillable: the controller stamps it from
 * the authenticated staff member, never from request input (same as
 * guests.created_by).
 */
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory, HasUuids;

    protected static function newFactory(): ReservationFactory
    {
        return ReservationFactory::new();
    }

    protected $fillable = [
        'hotel_id',
        'guest_id',
        'room_type_id',
        'check_in_date',
        'check_out_date',
        'adults',
        'children',
        'source',
        'status',
        'nightly_rate',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            // date:Y-m-d keeps the serialization to the calendar day, without
            // time components leaking into API responses.
            'check_in_date' => 'date:Y-m-d',
            'check_out_date' => 'date:Y-m-d',
            'adults' => 'integer',
            'children' => 'integer',
            'source' => ReservationSource::class,
            'status' => ReservationStatus::class,
            // decimal:2 keeps money as an exact string ("4500.00"), never a
            // float (decision D-5).
            'nightly_rate' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'uuid');
    }

    /**
     * The number of nights the window spans — the unit the nightly rate is
     * multiplied by once folio posting exists. check_out_date > check_in_date
     * is enforced at the boundary (FormRequest), so this is always >= 1.
     */
    public function nights(): int
    {
        return (int) $this->check_in_date->diffInDays($this->check_out_date);
    }
}
