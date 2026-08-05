<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widen `description` to TEXT: GitHub release bodies (used as the
     * package description) routinely exceed the 255-char VARCHAR limit,
     * causing a 1406 "Data too long" error on import.
     */
    public function up(): void
    {
        Schema::table('synopkg_packages', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('synopkg_packages', function (Blueprint $table) {
            $table->string('description')->nullable(false)->change();
        });
    }
};
