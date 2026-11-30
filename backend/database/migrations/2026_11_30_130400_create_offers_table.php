<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// One seller's price for one product. The product page lists these so the
// buyer can compare sellers. Stock is NOT stored: it's counted from
// available product_keys, so it can never drift out of sync.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_id')->constrained()->restrictOnDelete();
            $table->integer('price_cents');                 // integer cents: 1999 = €19.99
            $table->boolean('is_active')->default(true);    // "deleting" an offer = deactivating it
            $table->timestamps();

            // One offer per seller per product. Also serves lookups by product_id.
            $table->unique(['product_id', 'seller_id']);

            // "Cheapest offer for this product" (catalog cards, sort by price).
            $table->index(['product_id', 'price_cents']);
            $table->index('seller_id');
        });

        DB::statement('ALTER TABLE offers ADD CONSTRAINT offers_price_positive CHECK (price_cents > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
