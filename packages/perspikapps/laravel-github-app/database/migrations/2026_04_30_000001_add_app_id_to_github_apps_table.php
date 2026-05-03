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
        Schema::table(config('github-app.table_names.apps', 'github_apps'), function (Blueprint $table) {
            $table->string('app_id')->nullable()->after('name')
                ->comment('The numeric GitHub App ID assigned by GitHub (distinct from the OAuth client_id)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(config('github-app.table_names.apps', 'github_apps'), function (Blueprint $table) {
            $table->dropColumn('app_id');
        });
    }
};
