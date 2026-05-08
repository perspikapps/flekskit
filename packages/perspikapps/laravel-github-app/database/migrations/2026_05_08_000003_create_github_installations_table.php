<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the github_installations table.
 *
 * Represents a GitHub App installation on a user or organization account.
 * The primary key is the GitHub-assigned installation ID (non-auto-increment).
 * Linked to a GithubTarget via `target_id` (GitHub numeric account ID).
 *
 * Soft-deletes are used so that uninstalled apps can be restored if re-installed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.installations', 'github_installations');

        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table) {
            // GitHub-assigned installation ID; used directly as the PK.
            $table->unsignedBigInteger('id')->primary()
                ->comment('GitHub-assigned installation ID (non-auto-increment)');

            // FK to GithubTarget (GitHub numeric account ID).
            $table->unsignedBigInteger('target_id')->nullable()->index()
                ->comment('GitHub numeric target ID; references github_targets.id');
            $table->foreign('target_id')
                ->references('id')
                ->on(config('github-app.table_names.targets', 'github_targets'))
                ->nullOnDelete();

            // GitHub login of the installed account (user or org); for profile links.
            $table->string('target_login')->nullable()
                ->comment('GitHub login of the installed account');

            // Installation access tokens (encrypted at the application layer)
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();

            $table->json('metadata')->nullable();

            $table->string('status')->default('pending')
                ->comment('pending | active | suspended | uninstalled');

            $table->timestamp('installed_at')->nullable();
            $table->timestamp('uninstalled_at')->nullable();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.installations', 'github_installations'));
    }
};
