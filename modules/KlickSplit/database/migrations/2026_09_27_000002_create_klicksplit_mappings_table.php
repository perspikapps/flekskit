<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klicksplit_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monorepo_id')->constrained('klicksplit_monorepos')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedBigInteger('target_repository_id');
            $table->string('target_branch')->default('main');
            $table->string('direction')->default('both');
            $table->json('exclude_paths')->nullable();
            $table->string('last_split_sha', 40)->nullable();
            $table->string('last_merged_sha', 40)->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['monorepo_id', 'path']);
            $table->index('target_repository_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klicksplit_mappings');
    }
};
