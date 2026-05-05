<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends github_repositories and github_installations for installation linking.
 *
 * Changes to github_repositories:
 *   - Add `installation_id`  : nullable FK → github_installations.id; set when
 *                              an installation.created webhook arrives with a
 *                              repository list.
 *
 * Changes to github_installations:
 *   - Add `github_target_id` : nullable; stores the GitHub target (account) ID
 *                              so installations can be matched to GithubTarget
 *                              records created during OAuth.
 *   - Add `target_login`     : nullable; GitHub login of the installed account,
 *                              used to build external profile links in the UI.
 */
return new class extends Migration
{
    public function up(): void
    {
        $reposTable = config('github-app.table_names.repositories', 'github_repositories');
        $installsTable = config('github-app.table_names.installations', 'github_installations');

        if (Schema::hasTable($reposTable) && ! Schema::hasColumn($reposTable, 'installation_id')) {
            Schema::table($reposTable, function (Blueprint $table) use ($installsTable) {
                $table->unsignedBigInteger('installation_id')->nullable()->after('app_id')
                    ->comment('FK to github_installations; set when linked via installation webhook');
                $table->foreign('installation_id')
                    ->references('id')
                    ->on($installsTable)
                    ->nullOnDelete();
                $table->index('installation_id');
            });
        }

        if (Schema::hasTable($installsTable)) {
            Schema::table($installsTable, function (Blueprint $table) use ($installsTable) {
                if (! Schema::hasColumn($installsTable, 'github_target_id')) {
                    $table->unsignedBigInteger('github_target_id')->nullable()->after('target_id')
                        ->comment('GitHub account ID matching GithubTarget.github_target_id');
                    $table->index('github_target_id');
                }

                if (! Schema::hasColumn($installsTable, 'target_login')) {
                    $table->string('target_login')->nullable()->after('github_target_id')
                        ->comment('GitHub login of the installed account for profile links');
                }
            });
        }
    }

    public function down(): void
    {
        $reposTable = config('github-app.table_names.repositories', 'github_repositories');
        $installsTable = config('github-app.table_names.installations', 'github_installations');

        if (Schema::hasTable($reposTable) && Schema::hasColumn($reposTable, 'installation_id')) {
            Schema::table($reposTable, function (Blueprint $table) {
                $table->dropForeign(['installation_id']);
                $table->dropIndex(['installation_id']);
                $table->dropColumn('installation_id');
            });
        }

        if (Schema::hasTable($installsTable)) {
            Schema::table($installsTable, function (Blueprint $table) use ($installsTable) {
                if (Schema::hasColumn($installsTable, 'github_target_id')) {
                    $table->dropIndex(['github_target_id']);
                    $table->dropColumn('github_target_id');
                }

                if (Schema::hasColumn($installsTable, 'target_login')) {
                    $table->dropColumn('target_login');
                }
            });
        }
    }
};
