<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_oauth_codes table: short-lived, single-use PKCE authorization codes.
     */
    public function up(): void
    {
        Schema::create('kontext_oauth_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code_hash', 64)->unique();
            $table->foreignId('client_id')->constrained('kontext_oauth_clients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('server_id')->constrained('kontext_servers')->cascadeOnDelete();
            $table->text('redirect_uri');
            $table->string('code_challenge');
            $table->string('scope')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_oauth_codes');
    }
};
