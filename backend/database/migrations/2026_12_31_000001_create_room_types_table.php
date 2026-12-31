<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Hotel-owned data (rule R9): room categories belong to exactly
            // one hotel, like every other operational record.
            $table->foreignUuid('hotel_id')->constrained();
            // The category name shown to staff and guests ("Deluxe Double").
            // Unique per hotel: two categories with the same name would make
            // booking picks ambiguous, so duplicate names are a setup error.
            $table->string('name', 120);
            $table->text('description')->nullable();
            // Total guests the category sleeps. Adults and children are not
            // separated here; that split belongs to the reservation flow.
            $table->unsignedSmallInteger('max_occupancy')->default(2);
            // Default nightly rate for the category — the rate the
            // reservation flow falls back to until tariff plans (FR-01)
            // supersede it (assumption A-14). numeric(14,2) per decision D-5.
            $table->decimal('base_rate', 14, 2);
            // Retired categories stay visible for history but leave the
            // booking picks; no hard delete while rooms may reference them.
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hotel_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');
    }
};
