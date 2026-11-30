<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Marketplace sellers. Shown next to each offer so buyers can compare.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('name', 100);
            $table->decimal('rating', 2, 1)->default(0);           // 0.0 - 5.0 (a score, not money)
            $table->integer('completed_sales')->default(0);
            $table->timestamps();
        });

        // Postgres has no unsigned types, so the database itself enforces valid ranges.
        DB::statement('ALTER TABLE sellers ADD CONSTRAINT sellers_rating_range CHECK (rating BETWEEN 0 AND 5)');
        DB::statement('ALTER TABLE sellers ADD CONSTRAINT sellers_sales_non_negative CHECK (completed_sales >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};
