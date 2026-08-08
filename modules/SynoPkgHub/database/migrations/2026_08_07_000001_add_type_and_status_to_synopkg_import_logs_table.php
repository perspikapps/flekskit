<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add columns distinguishing the two import phases (sync_release vs
     * import_package) and their outcome (successful/skipped/failed).
     */
    public function up(): void
    {
        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->string('type')->default('import_package')->after('triggered_by');
            $table->string('status')->default('successful')->after('type');
        });

        // Backfill: every pre-existing row was written by the old single-phase
        // pipeline (today's ImportPackage), so it's an import_package entry;
        // its outcome is inferred from whether it recorded an error.
        DB::table('synopkg_import_logs')
            ->whereNotNull('error_message')
            ->update(['status' => 'failed']);
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->dropColumn(['type', 'status']);
        });
    }
};
