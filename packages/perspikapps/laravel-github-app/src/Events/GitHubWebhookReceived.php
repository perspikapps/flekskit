<?php

/**
 * GitHubWebhookReceived event
 *
 * @description Event dispatched when a GitHub webhook is received.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Perspikapps\LaravelGithubApp\Models\GitHubApp;

class GitHubWebhookReceived
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The GitHub App.
     *
     * @var \Perspikapps\LaravelGithubApp\Models\GitHubApp
     */
    public $app;

    /**
     * The event name (e.g., push, pull_request, installation).
     *
     * @var string
     */
    public $event;

    /**
     * The webhook payload data.
     *
     * @var array
     */
    public $payload;

    /**
     * The GitHub delivery ID.
     *
     * @var string
     */
    public $deliveryId;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(GitHubApp $app, string $event, array $payload, string $deliveryId)
    {
        $this->app = $app;
        $this->event = $event;
        $this->payload = $payload;
        $this->deliveryId = $deliveryId;
    }
}
