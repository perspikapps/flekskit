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
        Schema::create('synopkg_github_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('github_project_id')->constrained('synopkg_github_projects')->cascadeOnDelete();
            $table->string('release_tag');
            $table->string('release_url');
            $table->string('spk_url')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_github_releases');
    }
};
