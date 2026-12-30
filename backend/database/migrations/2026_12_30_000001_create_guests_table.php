<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Hotel-owned data (rule R9): every guest profile belongs to
            // exactly one hotel, like every other operational record.
            $table->foreignUuid('hotel_id')->constrained();
            $table->string('full_name');
            // The guest's contact number: the returning-guest lookup key
            // (FR-02) and, once verified, the WhatsApp channel. Indexed per
            // hotel; deliberately not unique so a shared family number does
            // not force data gymnastics (assumption A-13).
            $table->string('phone', 32);
            $table->string('email')->nullable();
            $table->string('whatsapp_number', 32)->nullable();
            // Free-form document type until the accepted-types configuration
            // is confirmed by the product owner (docs/prd.md "must be
            // confirmed": accepted identity-document types).
            $table->string('identity_document_type', 32)->nullable();
            $table->string('identity_document_reference', 64)->nullable();
            $table->boolean('whatsapp_consent')->default(false);
            $table->timestamp('whatsapp_consent_at')->nullable();
            // The staff member who registered the guest (FR-14 audit trail);
            // references the users external uuid column (CONVENTIONS.md:
            // UUID foreign keys).
            $table->foreignUuid('created_by')->nullable()->constrained('users', 'uuid')->nullOnDelete();
            $table->timestamps();

            $table->index(['hotel_id', 'phone']);
            $table->index(['hotel_id', 'full_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};
