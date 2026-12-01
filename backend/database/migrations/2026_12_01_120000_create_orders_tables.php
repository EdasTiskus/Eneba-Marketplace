<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Orders and their lines. See docs/ARCHITECTURE.md, "Checkout".
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            // UUID instead of 1, 2, 3...: order URLs can't be guessed or counted.
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending');   // App\Enums\OrderStatus
            $table->integer('total_cents');                      // computed on the server
            $table->char('currency', 3)->default('EUR');
            // Sent by the frontend once per checkout attempt. Same key again
            // (double click, retry) -> the existing order is returned.
            $table->uuid('idempotency_key');
            $table->timestamp('reserved_until');                 // keys are held until then
            $table->string('payment_reference', 100)->nullable();
            $table->string('failure_reason', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // The database itself guarantees: one order per (user, key).
            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'created_at']);            // order history, newest first
        });

        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_valid
            CHECK (status IN ('pending', 'paid', 'failed', 'expired'))");
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_positive CHECK (total_cents > 0)');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_paid_has_date
            CHECK (status <> 'paid' OR (paid_at IS NOT NULL AND payment_reference IS NOT NULL))");

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            // Snapshots: what the buyer saw and paid, even if the catalog changes later.
            $table->string('product_title', 200);
            $table->string('seller_name', 100);
            $table->integer('unit_price_cents');
            $table->integer('quantity');
            $table->timestamps();

            $table->index('order_id');
        });

        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_quantity_positive CHECK (quantity > 0)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_price_positive CHECK (unit_price_cents > 0)');

        // The foreign key postponed in the product_keys migration (order_items
        // didn't exist yet): a reserved/sold key must point at a real order line.
        Schema::table('product_keys', function (Blueprint $table) {
            $table->foreign('order_item_id')->references('id')->on('order_items')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_keys', function (Blueprint $table) {
            $table->dropForeign(['order_item_id']);
        });
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
