<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the kontext_oauth_clients table (RFC 7591 dynamic client registration).
     */
    public function up(): void
    {
        Schema::create('kontext_oauth_clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_id', 64)->unique();
            $table->string('name');
            $table->json('redirect_uris');
            $table->string('secret_hash', 64)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontext_oauth_clients');
    }
};
