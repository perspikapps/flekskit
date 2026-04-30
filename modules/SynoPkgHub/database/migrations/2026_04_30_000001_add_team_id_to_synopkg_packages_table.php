<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add team_id column to synopkg_packages to scope packages per team.
     */
    public function up(): void
    {
        Schema::table('synopkg_packages', function (Blueprint $table) {
            $table->foreignId('team_id')
                ->nullable()
                ->after('id')
                ->constrained('teams')
                ->nullOnDelete();
        });
    }

    /**
     * Remove team_id column from synopkg_packages.
     */
    public function down(): void
    {
        Schema::table('synopkg_packages', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropColumn('team_id');
        });
    }
};
