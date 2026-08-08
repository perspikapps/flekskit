<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A "synology" ImportLog entry records an inbound DSM catalog request,
     * not an import - it has no release tag or repository to attach to
     * (a token can span multiple repositories) and nothing "triggers" it
     * the way an import is triggered. Loosen those columns and add
     * `details` to hold the request's raw query string for troubleshooting.
     */
    public function up(): void
    {
        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->foreignId('github_repository_id')->nullable()->change();
        });

        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->string('release_tag')->nullable()->change();
        });

        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->string('triggered_by')->nullable()->change();
        });

        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->text('details')->nullable()->after('error_message');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->dropColumn('details');
        });

        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->string('triggered_by')->nullable(false)->change();
        });

        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->string('release_tag')->nullable(false)->change();
        });

        Schema::table('synopkg_import_logs', function (Blueprint $table) {
            $table->foreignId('github_repository_id')->nullable(false)->change();
        });
    }
};
