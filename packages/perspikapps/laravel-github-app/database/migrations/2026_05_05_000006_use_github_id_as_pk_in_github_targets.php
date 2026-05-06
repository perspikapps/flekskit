<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces the auto-increment `id` with the GitHub target ID as the primary key.
 *
 * Previously the `github_targets` table had:
 *   - `id`               (auto-increment PK)
 *   - `github_target_id` (GitHub numeric user/org ID)
 *
 * After this migration it has:
 *   - `id`               (non-auto-increment PK = GitHub numeric target ID)
 *
 * The `github_target_id` column is eliminated because `id` now carries that value.
 * All existing references in `github_installations.github_target_id` and
 * `github_repositories.github_target_id` still point to the same numeric value —
 * they are plain (non-FK) columns so no constraint changes are required.
 *
 * NOTE: This migration drops and re-creates the `github_targets` table.
 *       All existing rows are lost.  This is intentional: the schema change is
 *       incompatible with the old data layout, and targets are re-created
 *       automatically when users re-authorise via OAuth.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.targets', 'github_targets');

        // Drop the existing table (no FK constraints point to it)
        Schema::dropIfExists($table);

        Schema::create($table, function (Blueprint $table) {
            // id = GitHub numeric target ID (user or organisation), assigned by GitHub
            $table->unsignedBigInteger('id')->primary()
                ->comment('GitHub numeric target ID (user or organisation)');

            $table->foreignId('app_id')
                ->constrained(config('github-app.table_names.apps', 'github_apps'))
                ->cascadeOnDelete();

            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();

            $table->string('github_target_type')->default('user')
                ->comment('user or organization');
            $table->string('github_target_login')->nullable()
                ->comment('GitHub login/username for building profile URLs');

            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['app_id', 'id'], 'app_target_unique');
            $table->index(['tenant_id', 'app_id'], 'tenant_app_index');
        });
    }

    public function down(): void
    {
        $table = config('github-app.table_names.targets', 'github_targets');

        Schema::dropIfExists($table);

        Schema::create($table, function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_id')
                ->constrained(config('github-app.table_names.apps', 'github_apps'))
                ->cascadeOnDelete();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('github_target_id')->index();
            $table->string('github_target_type')->default('user');
            $table->string('github_target_login')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['app_id', 'github_target_id'], 'app_target_unique');
            $table->index(['tenant_id', 'app_id'], 'tenant_app_index');
        });
    }
};
