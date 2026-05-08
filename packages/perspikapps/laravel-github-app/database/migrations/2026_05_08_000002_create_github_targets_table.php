<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the github_targets table.
 *
 * Represents a GitHub user or organization that has authorized the GitHub App via OAuth.
 * The primary key is the GitHub-assigned numeric target ID (non-auto-increment).
 *
 * - User-type targets: linked to a local user via `owner_id`.
 * - Organization-type targets: no owner link required.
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
            // GitHub numeric target ID (user or organization); assigned by GitHub.
            $table->unsignedBigInteger('id')->primary()
                ->comment('GitHub numeric target ID (user or organization)');

            // The GitHub App that was authorized.
            $table->foreignId('app_id')
                ->constrained(config('github-app.table_names.apps', 'github_apps'))
                ->cascadeOnDelete();

            // The local authenticated user that performed the OAuth authorization.
            // Used for User-type visibility resolution through the user → tenant relation.
            $table->unsignedBigInteger('owner_id')->nullable()
                ->comment('Local user ID that performed the OAuth authorization');
            $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();

            // 'user' or 'organization'
            $table->string('github_target_type')->default('user')
                ->comment('user or organization');

            // GitHub login name; used for building external profile URLs.
            $table->string('github_target_login')->nullable()
                ->comment('GitHub login/username');

            // OAuth tokens (encrypted at the application layer)
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();

            $table->json('metadata')->nullable();
            $table->timestamps();

            // One target per (App, GitHub account); the GitHub numeric ID is unique per app.
            $table->unique(['app_id', 'id'], 'app_target_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.targets', 'github_targets'));
    }
};
