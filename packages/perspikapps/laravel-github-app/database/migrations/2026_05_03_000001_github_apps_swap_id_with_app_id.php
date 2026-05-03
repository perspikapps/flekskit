<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrate github_apps to use GitHub's numeric App ID as the primary key.
 *
 * The separate `app_id` column is removed; the `id` column now stores the
 * GitHub-assigned App ID directly (non-auto-increment).
 *
 * For existing rows without an app_id value the migration is skipped for
 * those rows — they retain their current auto-increment id and must be
 * updated manually after setting their app_id in config and re-running
 * `github-app:setup`.
 */
return new class extends Migration
{
    public function up(): void
    {
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        if (! Schema::hasTable($appsTable)) {
            return;
        }

        // Only proceed if the app_id column still exists (idempotent guard)
        if (! Schema::hasColumn($appsTable, 'app_id')) {
            return;
        }

        // Collect all child tables that have a FK pointing at github_apps.id.
        // Include both the old (github_app_installs) and new (github_installations) names
        // because this migration may run before the rename migration (2026_05_03_000002).
        $installationsTable = config('github-app.table_names.installations', 'github_installations');
        $childTables = array_unique([
            'github_app_installs',
            $installationsTable,
            config('github-app.table_names.repositories', 'github_repositories'),
            config('github-app.table_names.webhook_logs', 'github_webhook_logs'),
        ]);

        // Rows where app_id is set and distinct from id need to be re-keyed.
        $rows = DB::table($appsTable)
            ->whereNotNull('app_id')
            ->where('app_id', '!=', DB::raw('CAST(id AS CHAR)'))
            ->get(['id', 'app_id']);

        foreach ($rows as $row) {
            $oldId = (int) $row->id;
            $newId = (int) $row->app_id;

            if ($oldId === $newId) {
                continue;
            }

            // Skip if target id already exists (avoid duplicate PK)
            if (DB::table($appsTable)->where('id', $newId)->exists()) {
                continue;
            }

            // Update child table FK columns first
            foreach ($childTables as $childTable) {
                if (Schema::hasTable($childTable) && Schema::hasColumn($childTable, 'app_id')) {
                    DB::table($childTable)->where('app_id', $oldId)->update(['app_id' => $newId]);
                }
            }

            // Update the parent row id
            DB::table($appsTable)->where('id', $oldId)->update(['id' => $newId]);
        }

        // Drop the now-redundant app_id column
        Schema::table($appsTable, function (Blueprint $table) {
            $table->dropColumn('app_id');
        });
    }

    public function down(): void
    {
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        if (! Schema::hasTable($appsTable)) {
            return;
        }

        if (Schema::hasColumn($appsTable, 'app_id')) {
            return;
        }

        // Re-add app_id as a copy of id for rollback
        Schema::table($appsTable, function (Blueprint $table) {
            $table->string('app_id')->nullable()->after('name')
                ->comment('The numeric GitHub App ID assigned by GitHub (distinct from the OAuth client_id)');
        });

        // Copy id back into app_id using a database-agnostic approach
        DB::table($appsTable)->orderBy('id')->chunkById(200, function ($rows) use ($appsTable) {
            foreach ($rows as $row) {
                DB::table($appsTable)->where('id', $row->id)->update(['app_id' => (string) $row->id]);
            }
        });
    }
};
