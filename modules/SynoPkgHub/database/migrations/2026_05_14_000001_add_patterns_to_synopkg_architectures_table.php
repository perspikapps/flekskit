<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the `patterns` column to synopkg_architectures.
     *
     * Patterns is a comma-separated list of substrings used to match an
     * architecture against a .spk filename (case-insensitive).
     */
    public function up(): void
    {
        Schema::table('synopkg_architectures', function (Blueprint $table) {
            $table->string('patterns')->nullable()->after('family');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_architectures', function (Blueprint $table) {
            $table->dropColumn('patterns');
        });
    }
};
