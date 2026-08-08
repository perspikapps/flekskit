<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link a declared repository to the GitHub App repository it was connected
     * through, and add the per-repository automated-watch toggle.
     *
     * `github_repository_id` is nullable so existing rows created before the
     * OAuth-based connection flow keep working; the new create flow makes it
     * required at the form/Action level.
     */
    public function up(): void
    {
        Schema::table('synopkg_github_repositories', function (Blueprint $table) {
            $table->foreignId('github_repository_id')
                ->nullable()
                ->after('id')
                ->constrained('github_repositories')
                ->nullOnDelete();

            $table->boolean('watch_enabled')->default(true)->after('name');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_github_repositories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('github_repository_id');
            $table->dropColumn('watch_enabled');
        });
    }
};
