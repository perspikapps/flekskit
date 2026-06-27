<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the synopkg_catalog_tokens table.
     *
     * Each row is a per-team Synology catalog access token. Only the SHA-256
     * hash of the token is stored; the plaintext is shown to the user once,
     * at generation time, and never persisted. Revocation is a soft delete
     * so a revoked token is rejected immediately without losing its audit
     * trail (who generated it, when it was last used).
     */
    public function up(): void
    {
        Schema::create('synopkg_catalog_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('token_hash')->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_catalog_tokens');
    }
};
