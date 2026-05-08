<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the github_webhook_logs table.
 *
 * Records every incoming GitHub webhook event received by the application.
 * All webhooks are stored regardless of whether they trigger a dispatched event.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = config('github-app.table_names.webhook_logs', 'github_webhook_logs');

        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table) {
            $table->id();

            // The GitHub App that received the webhook.
            $table->foreignId('app_id')
                ->constrained(config('github-app.table_names.apps', 'github_apps'))
                ->cascadeOnDelete();

            // Optional: the installation and repository related to this webhook.
            $table->unsignedBigInteger('installation_id')->nullable()->index();
            $table->unsignedBigInteger('repository_id')->nullable()->index();

            // Webhook event type (X-GitHub-Event header), sub-action, and target.
            $table->string('event_type');
            $table->string('action')->nullable()
                ->comment('Webhook sub-action, e.g. created, deleted, published');
            $table->unsignedBigInteger('target_id')->nullable()->index()
                ->comment('Value of X-Github-Hook-Installation-Target-Id header');

            // GitHub delivery ID for idempotency / debugging.
            $table->string('delivery_id')->nullable();

            $table->json('payload')->nullable();

            $table->timestamps();

            $table->index(['app_id', 'event_type']);
            $table->index(['repository_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('github-app.table_names.webhook_logs', 'github_webhook_logs'));
    }
};
