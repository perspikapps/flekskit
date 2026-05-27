<?php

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
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;

class GithubAppEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Well-known GitHub webhook event type names.
     * Used as the default list when building filter options.
     */
    public const KNOWN_EVENT_TYPES = [
        'push',
        'pull_request',
        'issues',
        'installation',
        'installation_repositories',
        'release',
    ];

    /**
     * The GitHub App.
     */
    public GithubApp $app;

    /**
     * The GitHub installation.
     */
    public ?GithubAppInstallation $installation;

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
     * The repository ID (if resolved from payload).
     */
    public ?int $repositoryId;

    /**
     * The webhook action (e.g. "created", "deleted", "published").
     */
    public string $action;

    /**
     * The GitHub target ID (value of X-Github-Hook-Installation-Target-Id).
     */
    public ?int $targetId;

    /**
     * Create a new event instance.
     */
    public function __construct(
        GithubApp $app,
        ?GithubAppInstallation $installation,
        string $eventName,
        ?array $payload = [],
        ?string $deliveryId = '',
        ?int $repositoryId = null,
        string $action = '',
        ?int $targetId = null
    ) {
        $this->app = $app;
        $this->installation = $installation;
        $this->eventName = $eventName;
        $this->payload = $payload;
        $this->deliveryId = $deliveryId;
        $this->repositoryId = $repositoryId;
        $this->action = $action;
        $this->targetId = $targetId;
    }
}
