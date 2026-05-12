<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the github_apps table.
 *
 * Represents a registered GitHub Application. The primary key is the GitHub-assigned
 * numeric App ID (non-auto-increment), which is used for JWT-based installation
 * authentication.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.apps', 'github_apps');

        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table) {
            // GitHub-assigned numeric App ID; used directly as the PK.
            $table->unsignedBigInteger('id')->primary()
                ->comment('GitHub-assigned numeric App ID (non-auto-increment)');

            $table->string('name')->nullable();
            $table->string('slug')->nullable()->unique();

            // OAuth credentials
            $table->string('client_id')->nullable();
            $table->text('client_secret')->nullable();

            // Webhook / JWT credentials
            $table->text('webhook_secret')->nullable();
            $table->text('private_key')->nullable();

            // App permissions and event subscriptions (JSON arrays)
            $table->json('permissions')->nullable();
            $table->json('events')->nullable();

            // Arbitrary metadata for extensibility
            $table->json('metadata')->nullable();

            // Default visibility: public = visible to all tenants; private = opt-in per-tenant
            $table->string('visibility')->default('private')
                ->comment('public | private');

            // Sync status: tracks whether the record was synced from config or manually edited
            $table->string('sync_status')->nullable()
                ->comment('inactive-pending | active-synced | active-manual');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.apps', 'github_apps'));
    }
};
