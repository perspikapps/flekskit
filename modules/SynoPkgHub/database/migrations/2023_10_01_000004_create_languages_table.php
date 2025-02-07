<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the languages table.
     */
    public function up(): void
    {
        Schema::create('synopkg_languages', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->text('description')->nullable(); // Add description field
            $table->timestamps();
        });
    }

    /**
     * Drop the languages table.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_languages');
    }
};
