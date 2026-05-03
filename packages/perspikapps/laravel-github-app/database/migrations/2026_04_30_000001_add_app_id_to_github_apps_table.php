<?php

use Illuminate\Database\Migrations\Migration;

/**
 * This migration previously added a separate `app_id` column to github_apps.
 * That approach has been superseded: the `id` column is now the GitHub App ID.
 * This migration is kept as a no-op so existing migration histories are not broken.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // No-op: app_id is now the primary key (id column).
        // See 2026_05_03_000001_github_apps_swap_id_with_app_id for the actual migration.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
