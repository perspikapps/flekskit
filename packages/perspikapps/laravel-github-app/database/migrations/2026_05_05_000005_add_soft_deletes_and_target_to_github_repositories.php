<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add soft-delete support and github_target_id to the github_repositories table.
 *
 * - deleted_at : enables SoftDeletes so removed repositories can be restored.
 * - github_target_id : stores the GitHub user/org ID directly on the repository,
 *                      allowing queries scoped to a target without always joining
 *                      through github_installations.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('github-app.table_names.repositories', 'github_repositories');

        Schema::table($tableName, function (Blueprint $blueprint) use ($tableName) {
            if (! Schema::hasColumn($tableName, 'deleted_at')) {
                $blueprint->softDeletes();
            }

            if (! Schema::hasColumn($tableName, 'github_target_id')) {
                $blueprint->unsignedBigInteger('github_target_id')->nullable()->after('installation_id')->index();
            }
        });
    }

    public function down(): void
    {
        $tableName = config('github-app.table_names.repositories', 'github_repositories');

        Schema::table($tableName, function (Blueprint $blueprint) use ($tableName) {
            if (Schema::hasColumn($tableName, 'deleted_at')) {
                $blueprint->dropSoftDeletes();
            }

            if (Schema::hasColumn($tableName, 'github_target_id')) {
                $blueprint->dropColumn('github_target_id');
            }
        });
    }
};
