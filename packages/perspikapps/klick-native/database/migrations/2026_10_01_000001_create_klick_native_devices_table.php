<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klick_native_devices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->morphs('subject');
            $table->json('abilities')->nullable();
            $table->string('platform', 16);
            $table->string('os_version', 32)->nullable();
            $table->string('app_version', 32)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('name', 120)->nullable();
            $table->string('locale', 12)->nullable();
            $table->text('secret');
            $table->char('refresh_token_hash', 64)->nullable();
            $table->char('previous_refresh_token_hash', 64)->nullable();
            $table->char('refresh_family', 26)->nullable();
            $table->timestamp('refresh_expires_at')->nullable();
            $table->text('push_token')->nullable();
            $table->string('integrity_status', 16)->default('unknown');
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 32)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klick_native_devices');
    }
};
