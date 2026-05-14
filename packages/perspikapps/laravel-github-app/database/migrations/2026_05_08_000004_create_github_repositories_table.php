<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the github_repositories table.
 *
 * Represents a GitHub repository accessible through a GitHub App installation.
 * Linked to a GithubAppInstallation via `installation_id`.
 *
 * Soft-deletes are used so that removed repositories can be restored when an
 * installation is re-authorized.
 *
 * `allowed_event_types`: when null or empty all webhook events are allowed;
 * when set, only the listed event types are dispatched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.repositories', 'github_repositories');

        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table) {
            $table->id();

            // FK to GithubAppInstallation.
            $table->unsignedBigInteger('installation_id')->nullable()->index()
                ->comment('FK to github_installations');
            $table->foreign('installation_id')
                ->references('id')
                ->on(config('github-app.table_names.installations', 'github_installations'))
                ->nullOnDelete();

            $table->string('full_name')->unique();
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('url')->nullable();

            // JSON array of event types to dispatch; null/empty means all events allowed.
            $table->json('allowed_event_types')->nullable()
                ->comment('Allowed webhook event types; null = all events allowed');

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.repositories', 'github_repositories'));
    }
};
