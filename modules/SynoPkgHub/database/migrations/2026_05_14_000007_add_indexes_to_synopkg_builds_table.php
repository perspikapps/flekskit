<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add composite indexes on synopkg_builds to support the asset-idempotency
     * look-ups performed by ImportPackage (match by version_id+asset_id and
     * version_id+url separately to avoid duplicate builds on re-publish).
     */
    public function up(): void
    {
        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->index(['version_id', 'asset_id'], 'synopkg_builds_version_asset_idx');
            $table->index(['version_id', 'url'], 'synopkg_builds_version_url_idx');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->dropIndex('synopkg_builds_version_asset_idx');
            $table->dropIndex('synopkg_builds_version_url_idx');
        });
    }
};
