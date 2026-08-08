<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the github_releases table.
 *
 * Represents a GitHub release associated with a tracked repository.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.releases', 'github_releases');

        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table) {
            $table->id();

            $table->foreignId('repository_id')
                ->constrained(config('github-app.table_names.repositories', 'github_repositories'))
                ->cascadeOnDelete();

            $table->string('release_tag');
            $table->string('release_url');
            $table->json('metadata')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.releases', 'github_releases'));
    }
};
