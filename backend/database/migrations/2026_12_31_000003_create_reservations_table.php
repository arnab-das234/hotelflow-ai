<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Hotel-owned data (rule R9): every reservation belongs to exactly
            // one hotel, like every other operational record.
            $table->foreignUuid('hotel_id')->constrained();
            // Who will stay. A registry profile of the same hotel — the
            // scoped FormRequest rule turns an out-of-hotel guest into a
            // 422 before the foreign key could ever complain.
            $table->foreignUuid('guest_id')->constrained();
            // What was booked: the category, not the physical room. Room
            // allocation happens at check-in (stay module); until then the
            // reservation carries no room reference at all, so availability
            // cannot silently break when rooms move between categories.
            $table->foreignUuid('room_type_id')->constrained();
            // The stay window in hotel-local dates (A-9). Checkout is
            // strictly after check-in: a stay spans at least one night,
            // which is also what prices nights = (check_out - check_in).
            $table->date('check_in_date');
            $table->date('check_out_date');
            // The adults/children split that room_types.max_occupancy
            // deliberately does not carry (A-14 wording there points here).
            // The occupancy rule (adults + children <= max_occupancy) is
            // validated in the FormRequest against the referenced category.
            $table->unsignedSmallInteger('adults')->default(1);
            $table->unsignedSmallInteger('children')->default(0);
            // Where the reservation came from (FR-04 "Reservations, walk-ins"):
            // a booking arrives ahead of the stay, a walk-in is created by
            // the front desk with the guest standing at the counter.
            $table->string('source', 32)->default('booking');
            // Lifecycle state. The stay module will add the arrival-side
            // states (checked-in, completed, no-show) when check-in exists;
            // today a reservation starts confirmed and cancellation gets its
            // own transition endpoint with policy rules (deadline, penalty)
            // that the product owner has not confirmed yet (A-16).
            $table->string('status', 32)->default('confirmed');
            // The nightly rate the reservation is priced at — a snapshot, so
            // later changes to the category's base_rate (or a future tariff
            // plan, A-14) never re-price an existing reservation retroactively.
            // Null is allowed in the column but not after creation: the
            // controller stamps the category's base_rate when omitted.
            $table->decimal('nightly_rate', 14, 2)->nullable();
            // Free-text note from the front desk ("anniversary, quiet room
            // requested"). No structured fields yet; requests for specific
            // rooms become allocations at check-in.
            $table->text('notes')->nullable();
            // The staff member who created the reservation (FR-14 audit
            // trail); references the users external uuid column, like
            // guests.created_by (CONVENTIONS.md: UUID foreign keys).
            $table->foreignUuid('created_by')->nullable()->constrained('users', 'uuid')->nullOnDelete();
            $table->timestamps();

            // Dashboard lists per lifecycle state; arrivals calendars and
            // the availability queries read the window by category.
            $table->index(['hotel_id', 'status']);
            $table->index(['hotel_id', 'guest_id']);
            $table->index(['hotel_id', 'room_type_id']);
            $table->index(['hotel_id', 'check_in_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
