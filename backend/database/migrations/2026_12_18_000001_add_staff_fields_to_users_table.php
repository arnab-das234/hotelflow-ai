<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The users table may already contain rows (the framework skeleton's
        // columns predate this migration), so new columns are added as
        // nullable first and backfilled before any NOT NULL constraint would
        // apply. is_active gets a default instead of a backfill.
        Schema::table('users', function (Blueprint $table) {
            // Externally visible identifier. The framework's integer key stays
            // internal and is never exposed in API responses (see CONVENTIONS.md).
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->foreignUuid('hotel_id')->nullable()->constrained()->after('uuid');
            $table->string('role')->nullable()->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->index(['hotel_id', 'role']);
        });

        // PostgreSQL 13+ ships gen_random_uuid() in the core; dev databases
        // hold only fixture rows, so this backfill is small.
        DB::statement('update users set uuid = gen_random_uuid() where uuid is null');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['hotel_id', 'role']);
            $table->dropConstrainedForeignId('hotel_id');
            $table->dropUnique(['uuid']);
            $table->dropColumn(['uuid', 'role', 'is_active']);
        });
    }
};
