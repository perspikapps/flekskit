<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * ImportLogType::ImportPackage was renamed to ImportRelease to match the
     * ImportPackage action being replaced by ImportRelease.
     */
    public function up(): void
    {
        DB::table('synopkg_import_logs')->where('type', 'import_package')->update(['type' => 'import_release']);
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        DB::table('synopkg_import_logs')->where('type', 'import_release')->update(['type' => 'import_package']);
    }
};
