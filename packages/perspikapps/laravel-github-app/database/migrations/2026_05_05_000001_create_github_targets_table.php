<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the github_targets table.
 *
 * A "target" represents a GitHub user or organisation that has authorised the
 * GitHub App via the OAuth flow. It stores the OAuth tokens and links the
 * GitHub entity (identified by github_target_id) to a local team (tenant_id).
 *
 * The github_target_id matches the value of the
 * X-Github-Hook-Installation-Target-Id webhook header, allowing incoming
 * webhooks to be scoped to the correct tenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.targets', 'github_targets');

        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_id')
                ->constrained(config('github-app.table_names.apps', 'github_apps'))
                ->cascadeOnDelete();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('github_target_id')->index();
            $table->string('github_target_type')->default('user')
                ->comment('user or organization');
            $table->string('github_target_login')->nullable()
                ->comment('GitHub login/username for building profile URLs');
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['app_id', 'github_target_id'], 'app_target_unique');
            $table->index(['tenant_id', 'app_id'], 'tenant_app_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.targets', 'github_targets'));
    }
};
