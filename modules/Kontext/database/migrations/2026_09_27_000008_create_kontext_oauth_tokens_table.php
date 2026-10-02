<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_oauth_tokens table: hashed access / refresh token pairs bound to a user and a server.
     */
    public function up(): void
    {
        Schema::create('kontext_oauth_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('access_hash', 64)->unique();
            $table->string('refresh_hash', 64)->nullable()->unique();
            $table->foreignId('client_id')->constrained('kontext_oauth_clients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('server_id')->constrained('kontext_servers')->cascadeOnDelete();
            $table->string('scope')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('refresh_expires_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_oauth_tokens');
    }
};
