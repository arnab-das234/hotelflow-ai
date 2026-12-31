<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Hotel-owned data (rule R9): every physical room belongs to
            // exactly one hotel.
            $table->foreignUuid('hotel_id')->constrained();
            // The category the room realises. Allocations and availability
            // reference the category; the physical room is the allocable
            // unit the front desk assigns at check-in.
            $table->foreignUuid('room_type_id')->constrained();
            // The physical room label ("101", "G-04"). The database unique
            // index is the hard guarantee against duplicates per hotel; the
            // FormRequest rule turns the same conflict into a friendly 422.
            $table->string('room_number', 16);
            // Human floor label until the floors configuration feature
            // (FR-01) defines its own table (assumption A-15).
            $table->string('floor', 32)->nullable();
            // Housekeeping and front-office state (FR-04: cleaning status,
            // maintenance blocking). Values are the App\Domain\Room\RoomStatus
            // enum. Occupancy is deliberately not a stored state — it is
            // derived from an active stay once the stay module exists
            // (assumption A-15).
            $table->string('status', 32)->default('available');
            $table->timestamps();

            $table->unique(['hotel_id', 'room_number']);
            $table->index(['hotel_id', 'status']); // dashboard lists per state
            $table->index(['hotel_id', 'room_type_id']); // availability queries
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
