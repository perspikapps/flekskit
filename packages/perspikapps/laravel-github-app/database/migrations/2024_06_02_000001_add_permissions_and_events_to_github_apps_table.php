<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table(config('github-app.table_names.apps', 'github_apps'), static function (Blueprint $table): void {
            $table->json('permissions')->nullable()->after('private_key');
            $table->json('events')->nullable()->after('permissions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(config('github-app.table_names.apps', 'github_apps'), static function (Blueprint $table): void {
            $table->dropColumn(['permissions', 'events']);
        });
    }
};
