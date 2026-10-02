<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Device-only (mobile surface, local SQLite): requests waiting to reach the server.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klick_native_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 64)->unique();
            $table->string('stream', 120);
            $table->unsignedTinyInteger('priority')->default(0);
            $table->string('method', 8);
            $table->string('endpoint', 255);
            $table->json('payload')->nullable();
            $table->unsignedInteger('bytes')->default(0);
            $table->boolean('droppable')->default(false);
            $table->string('status', 16)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('sending_since')->nullable();
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'priority', 'next_attempt_at']);
            $table->index(['stream', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klick_native_outbox');
    }
};
