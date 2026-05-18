<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add `url` to synopkg_builds and make `checksum` nullable.
     *
     * URL-only builds do not have a local file or checksum; storing the
     * browser_download_url lets the API serve the file from GitHub directly.
     */
    public function up(): void
    {
        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->string('url')->nullable()->after('path');
            $table->string('checksum')->nullable()->change();
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->dropColumn('url');
            $table->string('checksum')->nullable(false)->change();
        });
    }
};
