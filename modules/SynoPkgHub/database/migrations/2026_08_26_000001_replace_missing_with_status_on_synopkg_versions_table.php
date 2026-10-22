<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the overloaded `missing` boolean - written by two different
     * actions with two different formulas - with a single `status` column
     * owned exclusively by the ImportRelease action.
     */
    public function up(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->string('status')->default('declared')->after('missing');
        });

        DB::table('synopkg_versions')->where('missing', true)->update(['status' => 'missing']);

        // A non-missing row previously meant "an spk asset was found", which
        // is the closest available approximation of "imported" for rows
        // created before this column existed.
        DB::table('synopkg_versions')->where('missing', false)->update(['status' => 'imported']);

        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->dropColumn('missing');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->boolean('missing')->default(false)->after('status');
        });

        DB::table('synopkg_versions')->where('status', 'missing')->update(['missing' => true]);

        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
