<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Make core GitHub App fields nullable so that records can be created
 * with only an ID via the App ID registration modal, with remaining
 * fields completed on the edit page.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        Schema::table($appsTable, function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('client_id')->nullable()->change();
            $table->text('client_secret')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        Schema::table($appsTable, function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->string('client_id')->nullable(false)->change();
            $table->text('client_secret')->nullable(false)->change();
        });
    }
};
