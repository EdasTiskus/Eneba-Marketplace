<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// One sellable listing = game + platform + region,
// e.g. "Elden Ring – Steam Key – EUROPE". Same as Eneba: a Steam key and an
// Xbox key are different items with their own page.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 200)->unique();          // URL: /products/elden-ring-steam-europe
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('cover_image_url', 500)->nullable(); // null -> frontend draws a placeholder

            // restrictOnDelete: a platform/region that products use can't be deleted.
            $table->foreignId('platform_id')->constrained()->restrictOnDelete();
            $table->foreignId('region_id')->constrained()->restrictOnDelete();

            $table->string('type', 20);                     // game | dlc | gift_card (App\Enums\ProductType)
            $table->date('release_date')->nullable();

            // The "original" price discounts are shown against (-45%).
            // The CURRENT price is not stored here: it's the cheapest active offer.
            $table->integer('list_price_cents');

            $table->timestamps();

            // Postgres does NOT index foreign keys automatically. We filter by these.
            $table->index('platform_id');
            $table->index('region_id');
        });

        DB::statement("ALTER TABLE products ADD CONSTRAINT products_type_valid CHECK (type IN ('game', 'dlc', 'gift_card'))");
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_list_price_positive CHECK (list_price_cents > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
