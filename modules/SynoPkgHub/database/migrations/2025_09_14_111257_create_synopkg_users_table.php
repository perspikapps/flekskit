<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('synopkg_users', static function (Blueprint $table): void {
            $table->id();
            $table->string('display_name');
            $table->string('github_email');
            $table->string('github_username')->nullable();
            $table->text('github_token')->nullable();
            $table->json('github_data')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_users');
    }
};
