<?php

namespace App\Domain\Hotel\Models;

use Database\Factories\HotelFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A hotel property. Every operational record in the application belongs to
 * exactly one hotel through its hotel_id, even while a single hotel is served.
 */
class Hotel extends Model
{
    /** @use HasFactory<HotelFactory> */
    use HasFactory, HasUuids;

    protected $table = 'hotels';

    protected static function newFactory(): HotelFactory
    {
        return HotelFactory::new();
    }

    protected $fillable = [
        'name',
        'legal_name',
        'gstin',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postal_code',
        'country',
        'phone',
        'email',
        'whatsapp_number',
        'currency',
        'timezone',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
