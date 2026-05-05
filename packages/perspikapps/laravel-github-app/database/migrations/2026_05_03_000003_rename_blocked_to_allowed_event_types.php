<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replace `blocked_event_types` with `allowed_event_types` in github_repositories.
 *
 * Logic inversion: previously events listed in `blocked_event_types` were NOT
 * dispatched. Now events listed in `allowed_event_types` ARE dispatched; any
 * event not in the list is blocked. An empty / null value means all events are
 * allowed (no restriction).
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.repositories', 'github_repositories');

        if (! Schema::hasTable($table)) {
            return;
        }

        if (Schema::hasColumn($table, 'blocked_event_types') && ! Schema::hasColumn($table, 'allowed_event_types')) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('blocked_event_types', 'allowed_event_types');
            });
        }
    }

    public function down(): void
    {
        $table = config('github-app.table_names.repositories', 'github_repositories');

        if (! Schema::hasTable($table)) {
            return;
        }

        if (Schema::hasColumn($table, 'allowed_event_types') && ! Schema::hasColumn($table, 'blocked_event_types')) {
            Schema::table($table, function (Blueprint $table) {
                $table->renameColumn('allowed_event_types', 'blocked_event_types');
            });
        }
    }
};
