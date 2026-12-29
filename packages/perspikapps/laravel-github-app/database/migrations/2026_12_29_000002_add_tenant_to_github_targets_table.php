<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records the tenant (e.g. team) in which a GitHub account was connected.
 *
 * Accounts connected earlier keep an empty tenant: only their owner sees them,
 * until they connect the account again from the tenant that should have it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('github-app.table_names.targets', 'github_targets'), function (Blueprint $table) {
            $table->string('tenant_type')->nullable();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->index(['tenant_type', 'tenant_id'], 'github_targets_tenant_index');
        });
    }

    public function down(): void
    {
        Schema::table(config('github-app.table_names.targets', 'github_targets'), function (Blueprint $table) {
            $table->dropIndex('github_targets_tenant_index');
            $table->dropColumn(['tenant_type', 'tenant_id']);
        });
    }
};
