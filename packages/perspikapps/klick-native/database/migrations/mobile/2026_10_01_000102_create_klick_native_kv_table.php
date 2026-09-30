<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Device-only (mobile surface, local SQLite): last known server responses
 * for offline reads, validated with ETags.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klick_native_kv', function (Blueprint $table) {
            $table->string('key', 191)->primary();
            $table->json('value')->nullable();
            $table->string('etag', 191)->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamp('expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klick_native_kv');
    }
};
