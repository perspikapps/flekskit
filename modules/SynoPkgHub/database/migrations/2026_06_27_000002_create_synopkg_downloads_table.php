<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the synopkg_downloads table.
     *
     * Records each successful catalog download redirect, used as the data
     * source for the per-team consumption analytics UI.
     */
    public function up(): void
    {
        Schema::create('synopkg_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('build_id')->constrained('synopkg_builds')->cascadeOnDelete();
            $table->foreignId('architecture_id')->nullable()->constrained('synopkg_architectures')->nullOnDelete();
            $table->unsignedInteger('firmware_build')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_downloads');
    }
};
