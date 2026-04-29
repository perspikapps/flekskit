<?php

declare(strict_types=1);

/**
 * GitHubWebhookEvent
 *
 * @description Base class for GitHub webhook events
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

class GithubAppEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The GitHub App.
     */
    public GithubApp $app;

    /**
     * The GitHub installation.
     */
    public ?GithubAppInstall $installation;

    /**
     * The event name.
     */
    public string $eventName;

    /**
     * The webhook payload data.
     */
    public array $payload;

    /**
     * The GitHub delivery ID.
     */
    public string $deliveryId;

    /**
     * Create a new event instance.
     */
    public function __construct(
        GithubApp $app,
        ?GithubAppInstall $installation,
        string $eventName,
        ?array $payload = [],
        ?string $deliveryId = ''
    ) {
        $this->app = $app;
        $this->installation = $installation;
        $this->eventName = $eventName;
        $this->payload = $payload;
        $this->deliveryId = $deliveryId;
    }
}
