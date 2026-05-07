<?php

/**
 * WebhookReceivedEvent
 *
 * @description Dispatched for every GitHub webhook, always.
 *              Used by WebhookLogListener to persist the log entry.
 *              This is a standalone event and does NOT extend GithubAppEvent.
 *
 *              Fields match the webhook log schema:
 *                event / action / app_id / target_id / timestamp
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;

class GithubWebhookReceivedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly GithubApp $app,
        public readonly ?GithubAppInstallation $installation,
        public readonly string $eventName,
        public readonly string $action,
        public readonly ?int $targetId,
        public readonly array $payload,
        public readonly string $deliveryId,
        public readonly ?int $repositoryId,
    ) {}
}
