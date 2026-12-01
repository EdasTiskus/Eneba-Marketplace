<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Backend-driven homepage: the layout (which blocks, in which order) and the
// banner content live in the database, not in the frontend.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);              // banner | best_sellers | deals
            $table->string('title', 100);
            $table->integer('position');             // order on the page (ascending)
            $table->boolean('is_active')->default(true);
            $table->json('config')->nullable();      // per-block settings, e.g. {"limit": 12}
            $table->timestamps();

            $table->index(['is_active', 'position']);
        });

        DB::statement("ALTER TABLE home_sections ADD CONSTRAINT home_sections_type_valid
            CHECK (type IN ('banner', 'best_sellers', 'deals'))");

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('subtitle', 200)->nullable();
            $table->string('image_url', 500)->nullable();   // null -> the frontend draws a gradient
            $table->string('link_url', 300);                 // internal path, e.g. /store?type=gift_card
            $table->string('cta_label', 40)->default('Shop now');
            $table->integer('position');
            // Optional time window: seasonal banners appear and disappear by themselves.
            $table->timestamp('active_from')->nullable();
            $table->timestamp('active_to')->nullable();
            $table->timestamps();
        });

        // Banner links must stay inside the app (no links to other sites).
        DB::statement("ALTER TABLE banners ADD CONSTRAINT banners_link_internal
            CHECK (link_url LIKE '/%' AND link_url NOT LIKE '//%')");
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::dropIfExists('home_sections');
    }
};
