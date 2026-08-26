<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track whether a build's .spk was actually downloaded/parsed, instead
     * of inferring it from `checksum` being non-null. Serving now gates on
     * this column (Build::getServableAttribute()) rather than `active`
     * alone, so a build whose extraction silently failed can no longer be
     * advertised to DSM.
     */
    public function up(): void
    {
        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->string('status')->default('pending')->after('checksum');
        });

        DB::table('synopkg_builds')->whereNotNull('checksum')->update(['status' => 'ready']);
        DB::table('synopkg_builds')->whereNull('checksum')->update(['status' => 'failed']);
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
