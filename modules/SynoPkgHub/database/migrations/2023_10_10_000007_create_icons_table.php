<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to create the icons table.
     */
    public function up(): void
    {
        Schema::create('synopkg_icons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_id')->constrained('synopkg_versions')->onDelete('cascade');
            $table->enum('size', ['72', '120', '256']);
            $table->string('path');
            $table->timestamps();

            $table->unique(['version_id', 'size']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_icons');
    }
};
