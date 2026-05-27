<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            // Add description column, allow null for safe migration
            $table->text('description')->nullable()->after('guard_name');
        });

        // Fill description with capitalized name if not provided
        DB::table('roles')->whereNull('description')->update([
            'description' => DB::raw('CONCAT(UPPER(SUBSTRING(name, 1, 1)), LOWER(SUBSTRING(name, 2)))'),
        ]);

        Schema::table('roles', function (Blueprint $table) {
            // Make description NOT NULL after data has been filled above.
            // Note: MySQL does not allow default values on TEXT columns, so no ->default() is set.
            $table->text('description')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
