<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the `missing` flag to synopkg_versions.
     *
     * When a release tag is imported but no .spk assets are found the version
     * is marked as missing so operators can identify incomplete imports.
     */
    public function up(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->boolean('missing')->default(false)->after('insert_date');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->dropColumn('missing');
        });
    }
};
