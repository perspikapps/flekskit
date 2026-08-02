<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Change the `version` column in synopkg_versions from integer to string.
     *
     * Version strings such as 'v1.0.0' are not integers; the original column
     * type was incorrect and caused insert failures when release tags were imported.
     */
    public function up(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table): void {
            $table->string('version')->change();
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table): void {
            $table->integer('version')->change();
        });
    }
};
