<?php

namespace App\Domain\Room\Models;

use App\Domain\Hotel\Models\Hotel;
use Database\Factories\RoomTypeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A room category of one hotel (FR-04 groundwork): the bookable product
 * ("Deluxe Double") with its capacity and default nightly rate. Physical
 * rooms realise a category; availability and allocation reference the
 * category, stays realise the room.
 */
class RoomType extends Model
{
    /** @use HasFactory<RoomTypeFactory> */
    use HasFactory, HasUuids;

    protected $table = 'room_types';

    protected static function newFactory(): RoomTypeFactory
    {
        return RoomTypeFactory::new();
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'hotel_id',
        'name',
        'description',
        'max_occupancy',
        'base_rate',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_occupancy' => 'integer',
            // decimal:2 keeps money as an exact string ("4500.00"), never a
            // float (decision D-5).
            'base_rate' => 'decimal:2',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
