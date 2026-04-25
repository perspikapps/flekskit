<?php

/**
 * EventHandlerService
 *
 * @description Service for handling GitHub webhook events
 */

namespace Perspikapps\LaravelGithubApp\Services;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallEvent;
use Perspikapps\LaravelGithubApp\Events\GitHubWebhookEvent;
use Perspikapps\LaravelGithubApp\Events\IssueEvent;
use Perspikapps\LaravelGithubApp\Events\PullRequestEvent;
use Perspikapps\LaravelGithubApp\Events\PushEvent;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

class EventHandlerService
{
    /**
     * Map of GitHub webhook event names to event classes.
     *
     * @var array<string, string>
     */
    protected array $eventMap = [
        'push' => PushEvent::class,
        'pull_request' => PullRequestEvent::class,
        'issues' => IssueEvent::class,
        'installation' => GithubAppInstallEvent::class,
        'release' => ReleaseEvent::class,
    ];

    /**
     * Get the event class for a given GitHub webhook event.
     */
    public function getEventClassForName(string $eventName): string
    {
        return $this->eventMap[$eventName] ?? GitHubWebhookEvent::class;
    }

    /**
     * Dispatch the appropriate event for a GitHub webhook event.
     */
    public function dispatchEvent(
        GithubApp $app,
        ?GithubAppInstall $installation,
        string $eventName,
        array $payload,
        string $deliveryId
    ): void {
        $eventClass = $this->getEventClassForName($eventName);

        Log::info("Dispatching {$eventClass} for {$eventName}", [
            'app_id' => $app->id,
            'installation_id' => $installation?->id,
            'delivery_id' => $deliveryId,
        ]);

        Event::dispatch(new $eventClass(
            $app,
            $installation,
            $eventName,
            $payload,
            $deliveryId
        ));
    }
}
