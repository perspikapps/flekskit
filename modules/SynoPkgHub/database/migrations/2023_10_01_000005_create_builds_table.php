<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations to create the builds table.
     */
    public function up(): void
    {
        Schema::create('synopkg_builds', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('version_id')->constrained('synopkg_versions')->onDelete('cascade');
            $table->foreignId('firmware_id')->constrained('synopkg_firmwares')->onDelete('cascade');
            $table->foreignId('publisher_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('asset_id')->nullable(); // Updated field
            $table->integer('extract_size')->nullable();
            $table->string('path')->nullable();
            $table->string('checksum'); // Updated field
            $table->timestamp('insert_date')->useCurrent();
            $table->boolean('active')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_builds');
    }
};
