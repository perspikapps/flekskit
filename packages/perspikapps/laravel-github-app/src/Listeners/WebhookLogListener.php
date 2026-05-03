<?php

/**
 * WebhookLogListener
 *
 * @description Listener that logs every GitHub webhook event to the database.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\WebhookReceivedEvent;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;

class WebhookLogListener
{
    /**
     * Handle the event.
     */
    public function handle(WebhookReceivedEvent $event): void
    {
        try {
            GithubWebhookLog::create([
                'app_id' => $event->app->id,
                'installation_id' => $event->installation?->id,
                'repository_id' => $event->repositoryId,
                'event_type' => $event->eventName,
                'delivery_id' => $event->deliveryId,
                'payload' => $event->payload,
                'is_blocked' => $event->isBlocked,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to log GitHub webhook event', ['error' => $e->getMessage()]);
        }
    }
}
