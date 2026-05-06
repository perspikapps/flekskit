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
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        Schema::table($appsTable, function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        Schema::table($appsTable, function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
