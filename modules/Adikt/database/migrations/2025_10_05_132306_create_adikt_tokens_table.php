<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('adikt_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('app_name');
            $table->string('domain');
            $table->json('tags')->nullable();
            $table->string('token')->unique();
            $table->string('tracker_id')->unique();
            $table->enum('status', ['active', 'expired', 'revoked'])->default('active');
            $table->timestamps();
            $table->index(['token', 'status']);
            $table->index('team_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adikt_tokens');
    }
};
