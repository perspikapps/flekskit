<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations to create the build_architecture pivot table.
     */
    public function up(): void
    {
        Schema::create('synopkg_build_architecture', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('build_id')->constrained('synopkg_builds')->onDelete('cascade');
            $table->foreignId('architecture_id')->constrained('synopkg_architectures')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_build_architecture');
    }
};
