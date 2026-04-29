<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('roles', static function (Blueprint $table): void {
            // Add description column, allow null for safe migration
            $table->text('description')->nullable()->after('guard_name');
        });

        // Fill description with capitalized name if not provided
        DB::table('roles')->whereNull('description')->update([
            'description' => DB::raw('CONCAT(UPPER(SUBSTRING(name, 1, 1)), LOWER(SUBSTRING(name, 2)))'),
        ]);

        Schema::table('roles', static function (Blueprint $table): void {
            // Make description column non-nullable after filling
            $table->text('description')->nullable(false)->default('')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', static function (Blueprint $table): void {
            $table->dropColumn('description');
        });
    }
};
