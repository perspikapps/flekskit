<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klicksplit_monorepos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('github_repository_id');
            $table->string('branch')->default('main');
            $table->boolean('auto_split')->default(true);
            $table->boolean('split_tags')->default(true);
            $table->boolean('auto_merge_back')->default(true);
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['team_id', 'github_repository_id']);
            $table->index('github_repository_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klicksplit_monorepos');
    }
};
