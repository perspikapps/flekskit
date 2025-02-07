<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to create the package_user_maintainer pivot table.
     */
    public function up(): void
    {
        Schema::create('synopkg_user_maintainer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('synopkg_packages')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('package_user_maintainer');
    }
};
