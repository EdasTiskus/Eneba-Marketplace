<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lookup table for the "Platform" filter (Steam, Xbox, PlayStation...).
// A table instead of a PHP enum, so the frontend can load the filter options
// from the API instead of hardcoding them.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platforms', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();   // used in URLs/filters: ?platform=steam
            $table->string('name', 100);            // shown to users: "Steam"
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platforms');
    }
};
