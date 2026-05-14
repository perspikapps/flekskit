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
        Schema::table('synopkg_architectures', function (Blueprint $table) {
            $table->string('patterns')->nullable()->after('family')
                ->comment('Comma-separated filename patterns used to infer this architecture from an SPK asset name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('synopkg_architectures', function (Blueprint $table) {
            $table->dropColumn('patterns');
        });
    }
};
