<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the direct SPK download URL to synopkg_versions.
     */
    public function up(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table): void {
            $table->string('spk_download_url')->nullable()->after('report_url');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table): void {
            $table->dropColumn('spk_download_url');
        });
    }
};
