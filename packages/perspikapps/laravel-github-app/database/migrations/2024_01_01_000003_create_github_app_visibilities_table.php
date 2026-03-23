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
        $visibilitiesTable = config('github-app.table_names.visibilities', 'github_app_visibilities');
        $appsTable = config('github-app.table_names.apps', 'github_apps');

        Schema::create($visibilitiesTable, function (Blueprint $table) use ($appsTable) {
            $table->id();
            $table->unsignedBigInteger('github_app_id');
            $table->string('module_name');
            $table->string('related_key'); // String key instead of related_id
            $table->boolean('is_enabled')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['github_app_id', 'module_name', 'related_key'], 'github_app_visibility_lookup');
            $table->index(['related_key', 'is_enabled'], 'related_key_enabled_apps');

            // Foreign key constraints
            $table->foreign('github_app_id')->references('id')->on($appsTable)->onDelete('cascade');

            // Unique constraint to prevent duplicate visibility rules
            $table->unique(['github_app_id', 'module_name', 'related_key'], 'unique_app_module_related');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.visibilities', 'github_app_visibilities'));
    }
};
