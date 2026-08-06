<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the synopkg_catalog_grants table.
     *
     * A grant opts a team into read-only visibility of another team's
     * repository catalog. No record means "not shared"; a record with
     * `enabled = false` keeps a revoked grant around for auditing, mirroring
     * the laravel-github-app package's GithubAppVisibility pattern.
     */
    public function up(): void
    {
        Schema::create('synopkg_catalog_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_git_repository_id')
                ->constrained('synopkg_github_repositories')
                ->cascadeOnDelete();
            $table->foreignId('granted_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('granted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->unique(['package_git_repository_id', 'granted_team_id'], 'synopkg_catalog_grants_unique');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('synopkg_catalog_grants');
    }
};
