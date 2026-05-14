<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add `github_repository_id` FK to synopkg_packages.
     *
     * Links a package to the GitHub repository it was imported from,
     * enabling tenant-scoped filtering through the repository relation.
     */
    public function up(): void
    {
        Schema::table('synopkg_packages', function (Blueprint $table) {
            $table->foreignId('github_repository_id')
                ->nullable()
                ->after('id')
                ->constrained('synopkg_github_repositories')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_packages', function (Blueprint $table) {
            $table->dropForeignIdFor(\Modules\SynoPkgHub\Models\GithubRepository::class, 'github_repository_id');
            $table->dropColumn('github_repository_id');
        });
    }
};
