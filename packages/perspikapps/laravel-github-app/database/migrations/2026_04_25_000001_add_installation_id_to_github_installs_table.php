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
        $tableName = config('github-app.table_names.installs', 'github_app_installs');

        if (! Schema::hasTable($tableName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            if (! Schema::hasColumn($tableName, 'installation_id')) {
                $table->bigInteger('installation_id')->nullable()->unsigned()->after('app_id');
                $table->index('installation_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableName = config('github-app.table_names.installs', 'github_app_installs');

        if (! Schema::hasTable($tableName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            if (Schema::hasColumn($tableName, 'installation_id')) {
                $table->dropIndex(['installation_id']);
                $table->dropColumn('installation_id');
            }
        });
    }
};
