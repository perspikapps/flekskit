<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations to create the architectures table.
     */
    public function up(): void
    {
        Schema::create('synopkg_architectures', static function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('family');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_architectures');
    }
};
