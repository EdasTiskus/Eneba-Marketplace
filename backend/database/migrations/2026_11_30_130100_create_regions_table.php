<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lookup table for the "Region" filter: where a key can be activated.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();   // used in filters: ?region=europe
            $table->string('name', 100);            // shown to users: "Europe"
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};
