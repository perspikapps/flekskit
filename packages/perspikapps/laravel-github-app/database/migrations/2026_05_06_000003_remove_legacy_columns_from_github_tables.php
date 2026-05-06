<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove legacy columns from github_repositories, github_targets, and github_installations.
 *
 * github_repositories:
 *   - Drop `app_id`       : repos are reached through installation → target → app.
 *   - Drop `tenant_id`    : tenancy is scoped through installation.
 *   - Drop `github_target_id` : target is reached through installation.
 *
 * github_targets:
 *   - Drop `user_id`  : the authorising local user is not needed on the target.
 *   - Drop `tenant_id`: tenancy will be inferred from the installation chain.
 *
 * github_installations:
 *   - Drop `app_id`      : app is reached through target → app.
 *   - Drop `user_id`     : the local user is not stored on the installation.
 *   - Drop `tenant_id`   : tenancy is inferred from the linked target.
 *   - Drop `target_type` : type is available through the GithubTarget record.
 *   - Drop string `target_id` (old GitHub string ID placeholder).
 *   - Rename integer `github_target_id` → `target_id` (FK to github_targets.id).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->dropRepositoryColumns();
        $this->dropTargetColumns();
        $this->cleanInstallationsColumns();
    }

    public function down(): void
    {
        $this->restoreInstallationsColumns();
        $this->restoreTargetColumns();
        $this->restoreRepositoryColumns();
    }

    /**
     * Drop legacy columns from github_repositories.
     */
    private function dropRepositoryColumns(): void
    {
        $table = config('github-app.table_names.repositories', 'github_repositories');

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            $this->dropIndexesReferencingColumns($blueprint, $table, ['app_id', 'tenant_id', 'github_target_id'], ['app_id']);

            if (Schema::hasColumn($table, 'app_id')) {
                try {
                    $blueprint->dropForeign(['app_id']);
                } catch (Throwable) {
                }
                $blueprint->dropColumn('app_id');
            }

            if (Schema::hasColumn($table, 'tenant_id')) {
                $blueprint->dropColumn('tenant_id');
            }

            if (Schema::hasColumn($table, 'github_target_id')) {
                $blueprint->dropColumn('github_target_id');
            }
        });
    }

    /**
     * Drop user_id and tenant_id from github_targets.
     */
    private function dropTargetColumns(): void
    {
        $table = config('github-app.table_names.targets', 'github_targets');

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            $this->dropIndexesReferencingColumns($blueprint, $table, ['user_id', 'tenant_id']);

            if (Schema::hasColumn($table, 'user_id')) {
                $blueprint->dropColumn('user_id');
            }

            if (Schema::hasColumn($table, 'tenant_id')) {
                try {
                    $blueprint->dropForeign(['tenant_id']);
                } catch (Throwable) {
                }
                $blueprint->dropColumn('tenant_id');
            }
        });
    }

    /**
     * Clean up github_installations: drop legacy columns and rename github_target_id → target_id.
     */
    private function cleanInstallationsColumns(): void
    {
        $table = config('github-app.table_names.installations', 'github_installations');

        if (! Schema::hasTable($table)) {
            return;
        }

        // Step 1: drop legacy columns (including the old string target_id)
        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            $this->dropIndexesReferencingColumns($blueprint, $table, ['app_id', 'user_id', 'tenant_id', 'target_type', 'target_id'], ['app_id', 'user_id', 'tenant_id']);

            if (Schema::hasColumn($table, 'app_id')) {
                try {
                    $blueprint->dropForeign(['app_id']);
                } catch (Throwable) {
                }
                $blueprint->dropColumn('app_id');
            }

            if (Schema::hasColumn($table, 'user_id')) {
                try {
                    $blueprint->dropForeign(['user_id']);
                } catch (Throwable) {
                }
                $blueprint->dropColumn('user_id');
            }

            if (Schema::hasColumn($table, 'tenant_id')) {
                try {
                    $blueprint->dropForeign(['tenant_id']);
                } catch (Throwable) {
                }
                $blueprint->dropColumn('tenant_id');
            }

            if (Schema::hasColumn($table, 'target_type')) {
                $blueprint->dropColumn('target_type');
            }

            // Drop the old string target_id to make room for the integer rename
            if (Schema::hasColumn($table, 'target_id')) {
                $blueprint->dropColumn('target_id');
            }
        });

        // Step 2: rename integer github_target_id → target_id
        if (Schema::hasColumn($table, 'github_target_id')) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('github_target_id', 'target_id');
            });
        }
    }

    /**
     * Drop indexes that reference any of the given columns.
     *
     * Foreign-key columns are skipped when the matching index only contains
     * that single column, since the foreign key drop already handles it.
     *
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $foreignKeyColumns
     */
    private function dropIndexesReferencingColumns(Blueprint $blueprint, string $table, array $columns, array $foreignKeyColumns = []): void
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['primary']) {
                continue;
            }

            if (empty(array_intersect($index['columns'], $columns))) {
                continue;
            }

            if (count($index['columns']) === 1 && in_array($index['columns'][0], $foreignKeyColumns, true)) {
                continue;
            }

            $blueprint->dropIndex($index['name']);
        }
    }

    /**
     * Restore github_installations to pre-migration state.
     */
    private function restoreInstallationsColumns(): void
    {
        $table = config('github-app.table_names.installations', 'github_installations');

        if (! Schema::hasTable($table)) {
            return;
        }

        // Rename target_id back to github_target_id
        if (Schema::hasColumn($table, 'target_id')) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('target_id', 'github_target_id');
            });
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            if (! Schema::hasColumn($table, 'target_id')) {
                $blueprint->string('target_id')->nullable();
            }

            if (! Schema::hasColumn($table, 'target_type')) {
                $blueprint->string('target_type')->nullable();
            }

            if (! Schema::hasColumn($table, 'tenant_id')) {
                $blueprint->unsignedBigInteger('tenant_id')->nullable()->index();
            }

            if (! Schema::hasColumn($table, 'user_id')) {
                $blueprint->unsignedBigInteger('user_id')->nullable()->index();
            }

            if (! Schema::hasColumn($table, 'app_id')) {
                $appsTable = config('github-app.table_names.apps', 'github_apps');
                $blueprint->unsignedBigInteger('app_id')->nullable();
                $blueprint->foreign('app_id')->references('id')->on($appsTable)->cascadeOnDelete();
            }
        });
    }

    /**
     * Restore github_targets to pre-migration state.
     */
    private function restoreTargetColumns(): void
    {
        $table = config('github-app.table_names.targets', 'github_targets');

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            if (! Schema::hasColumn($table, 'user_id')) {
                $blueprint->unsignedBigInteger('user_id')->nullable()->index();
            }

            if (! Schema::hasColumn($table, 'tenant_id')) {
                $blueprint->unsignedBigInteger('tenant_id')->nullable()->index();
            }
        });
    }

    /**
     * Restore github_repositories to pre-migration state.
     */
    private function restoreRepositoryColumns(): void
    {
        $table = config('github-app.table_names.repositories', 'github_repositories');

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            if (! Schema::hasColumn($table, 'github_target_id')) {
                $blueprint->unsignedBigInteger('github_target_id')->nullable()->index();
            }

            if (! Schema::hasColumn($table, 'tenant_id')) {
                $blueprint->unsignedBigInteger('tenant_id')->nullable()->index();
            }

            if (! Schema::hasColumn($table, 'app_id')) {
                $appsTable = config('github-app.table_names.apps', 'github_apps');
                $blueprint->unsignedBigInteger('app_id')->nullable();
                $blueprint->foreign('app_id')->references('id')->on($appsTable)->cascadeOnDelete();
            }
        });
    }
};
