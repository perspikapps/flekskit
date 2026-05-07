<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add owner_id to github_targets.
 *
 * Stores the local authenticated user ID that performed the OAuth authorisation
 * so that User-type visibility can be resolved through the user → tenant relation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('github-app.table_names.targets', 'github_targets'), function (Blueprint $table) {
            $table->unsignedBigInteger('owner_id')->nullable()->after('app_id');
            $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table(config('github-app.table_names.targets', 'github_targets'), function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->dropColumn('owner_id');
        });
    }
};
