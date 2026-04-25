<?php

/**
 * GitHubWebhookReceived
 *
 * @description Legacy event dispatched for every incoming GitHub webhook, kept for backward compatibility.
 * Uses a 4-argument constructor to match the legacy call signature in WebhookController.
 */

namespace Perspikapps\LaravelGithubApp\Events;

use Perspikapps\LaravelGithubApp\Models\GithubApp;

class GitHubWebhookReceived extends GithubAppEvent
{
    /**
     * Create a new event instance using the legacy 4-argument call signature.
     *
     * Called as: new GitHubWebhookReceived($app, $eventName, $payload, $deliveryId)
     */
    public function __construct(
        GithubApp $app,
        string $eventName,
        array $payload = [],
        string $deliveryId = ''
    ) {
        parent::__construct($app, null, $eventName, $payload, $deliveryId);
    }
}
