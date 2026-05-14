<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->string('url')->nullable()->after('path')
                ->comment('GitHub browser download URL for the SPK asset (URL-only, no local file)');
            $table->string('checksum')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('synopkg_builds', function (Blueprint $table) {
            $table->dropColumn('url');
            $table->string('checksum')->nullable(false)->change();
        });
    }
};
