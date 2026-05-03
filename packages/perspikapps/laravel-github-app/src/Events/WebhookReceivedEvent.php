<?php

/**
 * WebhookReceivedEvent
 *
 * @description Dispatched for every GitHub webhook, always — even when the event is blocked.
 *              Used by WebhookLogListener to persist the log entry.
 *              This is a standalone event and does NOT extend GithubAppEvent.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;

class WebhookReceivedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public readonly GithubApp $app,
        public readonly ?GithubInstallation $installation,
        public readonly string $eventName,
        public readonly array $payload,
        public readonly string $deliveryId,
        public readonly ?int $repositoryId,
        public readonly bool $isBlocked,
    ) {}
}
