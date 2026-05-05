<?php

/**
 * LogWebhookAction Action
 *
 * @description Persists a GitHub webhook event to the database log.
 *              Extracted from WebhookLogListener so it can also be called
 *              directly from other actions or controllers.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;

class LogWebhookAction
{
    /**
     * Persist a webhook event entry to the database.
     *
     * @param  GithubApp  $app  The GitHub App that received the webhook.
     * @param  GithubInstallation|null  $installation  The associated installation, if any.
     * @param  string  $eventName  GitHub event type (e.g. "push", "installation").
     * @param  string  $action  GitHub event action sub-type (e.g. "created", "deleted").
     * @param  int|null  $targetId  Value of X-Github-Hook-Installation-Target-Id header.
     * @param  array  $payload  Decoded webhook payload.
     * @param  string  $deliveryId  GitHub delivery ID (X-GitHub-Delivery header).
     * @param  int|null  $repositoryId  Local GithubRepository ID if resolved.
     */
    public function handle(
        GithubApp $app,
        ?GithubInstallation $installation,
        string $eventName,
        string $action,
        ?int $targetId,
        array $payload,
        string $deliveryId,
        ?int $repositoryId = null
    ): void {
        try {
            GithubWebhookLog::create([
                'app_id' => $app->id,
                'installation_id' => $installation?->id,
                'repository_id' => $repositoryId,
                'event_type' => $eventName,
                'action' => $action,
                'target_id' => $targetId,
                'delivery_id' => $deliveryId,
                'payload' => $payload,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to log GitHub webhook event', ['error' => $e->getMessage()]);
        }
    }
}
