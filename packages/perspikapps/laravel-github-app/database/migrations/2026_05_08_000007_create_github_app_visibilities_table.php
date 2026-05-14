<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the github_app_visibilities table.
 *
 * Stores per-tenant opt-in visibility for GitHub Apps.
 * No record = hidden (opt-in default).
 * The `tenant` relation is polymorphic to avoid hardcoding any tenant model class.
 *
 * A disabled record (`enabled = false`) is kept for auditing purposes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.visibility_records', 'github_app_visibilities');

        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table) {
            $table->id();

            $table->foreignId('github_app_id')
                ->constrained(config('github-app.table_names.apps', 'github_apps'))
                ->cascadeOnDelete();

            // Polymorphic tenant (e.g. Team, Organization — no hardcoded model reference).
            $table->string('tenant_type');
            $table->unsignedBigInteger('tenant_id');

            // false = soft-disabled; record is kept for audit trail.
            $table->boolean('enabled')->default(false);

            $table->timestamps();

            $table->index(['tenant_type', 'tenant_id'], 'gav_tenant_index');
            $table->unique(['github_app_id', 'tenant_type', 'tenant_id'], 'gav_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.visibility_records', 'github_app_visibilities'));
    }
};
