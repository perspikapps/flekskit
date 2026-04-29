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
            $table->string('sync_status')->nullable()->after('metadata')
                ->comment('synced = managed by CLI config sync; overwritten = admin has manually edited and CLI sync is disabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(config('github-app.table_names.apps', 'github_apps'), static function (Blueprint $table): void {
            $table->dropColumn('sync_status');
        });
    }
};
