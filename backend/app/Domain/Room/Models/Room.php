<?php

namespace App\Domain\Room\Models;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Room\RoomStatus;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A physical room of one hotel (FR-04 groundwork): the allocable unit the
 * front desk assigns at check-in. Its category carries capacity and rate;
 * the room carries the label, the floor and the operational state. Whether
 * a room is currently occupied is derived from an active stay once the
 * stay module exists (assumption A-15), not stored here.
 */
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory, HasUuids;

    protected $table = 'rooms';

    protected static function newFactory(): RoomFactory
    {
        return RoomFactory::new();
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'hotel_id',
        'room_type_id',
        'room_number',
        'floor',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => RoomStatus::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
}
