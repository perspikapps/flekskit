<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the synopkg_catalog_tokens table for team-scoped catalog access.
     */
    public function up(): void
    {
        Schema::create('synopkg_catalog_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Drop the synopkg_catalog_tokens table.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_catalog_tokens');
    }
};
