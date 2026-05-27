<?php

/**
 * EventHandlerService
 *
 * @description Service for handling GitHub webhook events
 */

namespace Perspikapps\LaravelGithubApp\Services;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GithubAppEvent;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallationEvent;
use Perspikapps\LaravelGithubApp\Events\GithubIssueEvent;
use Perspikapps\LaravelGithubApp\Events\GithubPullRequestEvent;
use Perspikapps\LaravelGithubApp\Events\GithubPushEvent;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;
use Perspikapps\LaravelGithubApp\Events\GithubRepositoriesEvent;
use Perspikapps\LaravelGithubApp\Events\GithubWebhookReceivedEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class EventHandlerService
{
    /**
     * Map of GitHub webhook event names to event classes.
     *
     * @var array<string, string>
     */
    protected array $eventMap = [
        'push' => GithubPushEvent::class,
        'pull_request' => GithubPullRequestEvent::class,
        'issues' => GithubIssueEvent::class,
        'installation' => GithubAppInstallationEvent::class,
        'installation_repositories' => GithubRepositoriesEvent::class,
        'release' => GithubReleaseEvent::class,
    ];

    /**
     * Get the event class for a given GitHub webhook event.
     */
    public function getEventClassForName(string $eventName): string
    {
        return $this->eventMap[$eventName] ?? GithubAppEvent::class;
    }

    /**
     * Dispatch the appropriate event for a GitHub webhook.
     *
     * Every webhook unconditionally:
     *   1. Fires WebhookReceivedEvent → WebhookLogListener (writes GithubWebhookLog).
     *   2. Fires the specific typed event (InstallEvent, PushEvent, ReleaseEvent …).
     *
     * The blocking feature has been removed. All received webhooks are dispatched.
     *
     * @param  int|null  $targetId  Value of X-Github-Hook-Installation-Target-Id header
     */
    public function dispatchEvent(
        GithubApp $app,
        ?GithubAppInstallation $installation,
        string $eventName,
        array $payload,
        string $deliveryId,
        ?int $targetId = null
    ): void {
        $eventClass = $this->getEventClassForName($eventName);

        // Extract the action sub-type from the payload (e.g. "created", "published")
        $action = $payload['action'] ?? '';

        // Derive target_id from the header value; fall back to the installation account id
        $resolvedTargetId = $targetId
            ?? (isset($payload['installation']['account']['id'])
                ? (int) $payload['installation']['account']['id']
                : null);

        // Find repository if available in payload
        $repository = null;
        $fullName = $payload['repository']['full_name'] ?? null;
        if ($fullName) {
            $repository = GithubRepository::where('full_name', $fullName)->first();
        }

        // Always fire WebhookReceivedEvent so WebhookLogListener can record it
        Event::dispatch(new GithubWebhookReceivedEvent(
            $app,
            $installation,
            $eventName,
            $action,
            $resolvedTargetId,
            $payload,
            $deliveryId,
            $repository?->id,
        ));

        // Always dispatch the typed event — no blocking
        Event::dispatch(new $eventClass(
            $app,
            $installation,
            $eventName,
            $payload,
            $deliveryId,
            $repository?->id,
            $action,
            $resolvedTargetId,
        ));

        Log::info("Dispatched {$eventClass} for {$eventName}", [
            'app_id' => $app->id,
            'installation_id' => $installation?->id,
            'action' => $action,
            'target_id' => $resolvedTargetId,
            'delivery_id' => $deliveryId,
        ]);
    }
}
