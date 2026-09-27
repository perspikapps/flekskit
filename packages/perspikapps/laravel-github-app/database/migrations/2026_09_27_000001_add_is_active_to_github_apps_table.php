<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add the is_active flag to github_apps.
 *
 * GithubApp casts and fills `is_active`, GithubApp::getApps() filters on it and
 * the Filament table displays it, but the column was never created.
 * Existing apps default to active.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.apps', 'github_apps');

        if (Schema::hasColumn($table, 'is_active')) {
            return;
        }

        Schema::table($table, function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name');
        });
    }

    public function down(): void
    {
        $table = config('github-app.table_names.apps', 'github_apps');

        if (Schema::hasColumn($table, 'is_active')) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
