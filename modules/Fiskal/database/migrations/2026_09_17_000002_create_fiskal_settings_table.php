<?php

namespace Modules\Fiskal\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One settings row per user: which presence rule applies, and how the
 * estimation engine weights history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiskal_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('presence_rule')->default('midnight_presence');
            $table->unsignedTinyInteger('estimation_lookback_years')->default(3);
            $table->decimal('estimation_decay', 4, 3)->default(0.700);
            $table->unsignedSmallInteger('estimation_k')->default(10);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiskal_settings');
    }
};
