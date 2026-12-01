<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Typo-tolerant search with Postgres trigrams (pg_trgm).
// A trigram is a 3-character chunk: "elden" -> "  e", " el", "eld", "lde", "den", "en ".
// A misspelling still shares most chunks with the right word, so it scores as similar.
return new class extends Migration
{
    public function up(): void
    {
        // Postgres plug-in providing similarity functions and trigram index types.
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        Schema::table('products', function (Blueprint $table) {
            // Alternative names letters alone can't reach: "gta 5" -> Grand Theft Auto V.
            $table->text('search_aliases')->nullable();
        });

        // GENERATED column: Postgres computes it from title + aliases on every
        // insert/update, so it can never drift out of sync.
        // Normalization (mirrored in PHP by App\Services\Catalog\SearchNormalizer):
        //   lowercase -> remove apostrophes (baldur's -> baldurs)
        //   -> any other run of non [a-z0-9] characters becomes one space -> trim.
        DB::statement(<<<'SQL'
            ALTER TABLE products ADD COLUMN search_text text GENERATED ALWAYS AS (
                btrim(regexp_replace(
                    regexp_replace(lower(title || ' ' || coalesce(search_aliases, '')), '[''’]', '', 'g'),
                    '[^a-z0-9]+', ' ', 'g'
                ))
            ) STORED
        SQL);

        // GIN trigram index: lets LIKE '%witch%' and similarity searches use an
        // index instead of reading every row.
        DB::statement('CREATE INDEX products_search_text_trgm ON products USING gin (search_text gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS products_search_text_trgm');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['search_text', 'search_aliases']);
        });
        // The pg_trgm extension is left installed: other objects may use it,
        // and having it installed is harmless.
    }
};
