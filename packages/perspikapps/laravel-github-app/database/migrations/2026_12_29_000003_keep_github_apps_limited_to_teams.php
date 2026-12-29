<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A public app is now open to every tenant, whatever its visibility records say.
 *
 * A public app that was switched off for some tenant becomes private, so that it stays
 * limited to the tenants it is enabled for.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table(config('github-app.table_names.apps', 'github_apps'))
            ->where('visibility', 'public')
            ->whereIn('id', DB::table(config('github-app.table_names.visibility_records', 'github_app_visibilities'))
                ->where('enabled', false)
                ->select('github_app_id'))
            ->update(['visibility' => 'private']);
    }

    public function down(): void
    {
        // Private is what the previous version enforced for every app, so nothing needs undoing.
    }
};
