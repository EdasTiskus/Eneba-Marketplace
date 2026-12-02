<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// New homepage block type "platforms" (shortcut tiles to the store, filtered
// by platform). The CHECK constraint listing allowed types must be replaced:
// Postgres can't modify a CHECK constraint in place.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE home_sections DROP CONSTRAINT home_sections_type_valid');
        DB::statement("ALTER TABLE home_sections ADD CONSTRAINT home_sections_type_valid
            CHECK (type IN ('banner', 'best_sellers', 'deals', 'platforms'))");
    }

    public function down(): void
    {
        DB::statement("DELETE FROM home_sections WHERE type = 'platforms'");
        DB::statement('ALTER TABLE home_sections DROP CONSTRAINT home_sections_type_valid');
        DB::statement("ALTER TABLE home_sections ADD CONSTRAINT home_sections_type_valid
            CHECK (type IN ('banner', 'best_sellers', 'deals'))");
    }
};
