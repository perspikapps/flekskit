<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the catalog access token columns to synopkg_team_settings.
     *
     * The token is what a team's Synology NAS uses (as a path segment in the
     * catalog feed URL) to authenticate and scope catalog requests to that
     * team's packages only.
     */
    public function up(): void
    {
        Schema::table('synopkg_team_settings', function (Blueprint $table) {
            $table->string('catalog_token')->nullable()->unique()->after('team_id');
            $table->timestamp('catalog_token_rotated_at')->nullable()->after('catalog_token');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_team_settings', function (Blueprint $table) {
            $table->dropColumn(['catalog_token', 'catalog_token_rotated_at']);
        });
    }
};
