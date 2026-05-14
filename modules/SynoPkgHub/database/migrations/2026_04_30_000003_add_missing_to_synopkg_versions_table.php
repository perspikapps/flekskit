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
        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->boolean('missing')->default(false)->after('insert_date')
                ->comment('True when a GitHub release has no .spk assets');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('synopkg_versions', function (Blueprint $table) {
            $table->dropColumn('missing');
        });
    }
};
