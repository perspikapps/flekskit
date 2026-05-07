<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the github_app_visibilities table.
 *
 * Stores per-tenant opt-in visibility for GitHub Apps. No record = hidden (opt-in default).
 * The `tenant` relation is polymorphic to avoid hardcoding App\Models\Team inside the package.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('github-app.table_names.visibility_records', 'github_app_visibilities'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('github_app_id')
                ->constrained(config('github-app.table_names.apps', 'github_apps'))
                ->cascadeOnDelete();
            $table->string('tenant_type');
            $table->unsignedBigInteger('tenant_id');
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
