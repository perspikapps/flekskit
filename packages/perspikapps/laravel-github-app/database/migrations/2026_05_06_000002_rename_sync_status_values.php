<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rename SyncStatus DB values to use the namespaced 'active-*' / 'inactive-*' format.
 *
 * Old → New:
 *   pending     → inactive-pending
 *   synced      → active-synced
 *   overwritten → active-manual
 */
return new class extends Migration
{
    private const MAP = [
        'pending' => 'inactive-pending',
        'synced' => 'active-synced',
        'overwritten' => 'active-manual',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        foreach (self::MAP as $old => $new) {
            DB::table($appsTable)->where('sync_status', $old)->update(['sync_status' => $new]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        foreach (array_flip(self::MAP) as $new => $old) {
            DB::table($appsTable)->where('sync_status', $new)->update(['sync_status' => $old]);
        }
    }
};
