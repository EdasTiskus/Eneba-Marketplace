<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The digital goods: one row per activation key a seller has in stock.
// Checkout safety depends on this table, so the database enforces as many
// rules as possible itself instead of trusting the PHP code alone.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();

            // Encrypted with APP_KEY (Eloquent 'encrypted' cast). A DB leak alone
            // doesn't reveal sellable keys. Ciphertext is randomized, so...
            $table->text('code');
            // ...duplicates are detected via a keyed SHA-256 fingerprint (HMAC).
            // UNIQUE: the same key can never be stored, and so never sold, twice.
            $table->char('code_hash', 64)->unique();

            $table->string('status', 20)->default('available'); // App\Enums\KeyStatus
            $table->timestamp('reserved_until')->nullable();      // reservation expiry during checkout

            // Which order line reserved/bought this key. The foreign key constraint
            // is added by the orders migration (order_items doesn't exist yet).
            $table->unsignedBigInteger('order_item_id')->nullable();

            $table->timestamps();

            // Checkout's hot query: "available keys for offer X".
            $table->index(['offer_id', 'status']);
            $table->index('order_item_id');
        });

        DB::statement("ALTER TABLE product_keys ADD CONSTRAINT product_keys_status_valid
            CHECK (status IN ('available', 'reserved', 'sold'))");

        // A reservation must have an expiry, otherwise a key could be stuck forever.
        DB::statement("ALTER TABLE product_keys ADD CONSTRAINT product_keys_reserved_has_expiry
            CHECK (status <> 'reserved' OR reserved_until IS NOT NULL)");

        // Available keys belong to nobody; reserved/sold keys always belong to an order line.
        DB::statement("ALTER TABLE product_keys ADD CONSTRAINT product_keys_owner_matches_status
            CHECK ((status = 'available') = (order_item_id IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('product_keys');
    }
};
