<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rename github_app_installs to github_installations.
 *
 * The github_installations table uses the GitHub-assigned Installation ID as
 * its primary key (non-auto-increment).  Any previous `install_id` or
 * `installation_id` column is removed because the `id` column now carries
 * that value directly.
 */
return new class extends Migration
{
    public function up(): void
    {
        $oldTable = 'github_app_installs';
        $newTable = config('github-app.table_names.installations', 'github_installations');

        // Rename if old table still exists
        if (Schema::hasTable($oldTable) && ! Schema::hasTable($newTable)) {
            Schema::rename($oldTable, $newTable);
        }

        if (! Schema::hasTable($newTable)) {
            return;
        }

        Schema::table($newTable, function (Blueprint $table) use ($newTable) {
            // Drop legacy install_id / installation_id columns if they exist
            foreach (['install_id', 'installation_id'] as $col) {
                if (Schema::hasColumn($newTable, $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    public function down(): void
    {
        $oldTable = 'github_app_installs';
        $newTable = config('github-app.table_names.installations', 'github_installations');

        if (Schema::hasTable($newTable) && ! Schema::hasTable($oldTable)) {
            Schema::rename($newTable, $oldTable);
        }
    }
};
