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
use Perspikapps\LaravelGithubApp\Events\InstallEvent;
use Perspikapps\LaravelGithubApp\Events\IssueEvent;
use Perspikapps\LaravelGithubApp\Events\PullRequestEvent;
use Perspikapps\LaravelGithubApp\Events\PushEvent;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;
use Perspikapps\LaravelGithubApp\Events\WebhookReceivedEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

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
        'installation' => InstallEvent::class,
        'release' => ReleaseEvent::class,
    ];

    /**
     * Get the event class for a given GitHub webhook event.
     */
    public function getEventClassForName(string $eventName): string
    {
        return $this->eventMap[$eventName] ?? GithubAppEvent::class;
    }

    /**
     * Dispatch the appropriate event for a GitHub webhook event.
     *
     * A repository may define `allowed_event_types`. When set, only events whose
     * type appears in that list are dispatched; all others are blocked.
     * When `allowed_event_types` is empty or null, all events are dispatched.
     */
    public function dispatchEvent(
        GithubApp $app,
        ?GithubInstallation $installation,
        string $eventName,
        array $payload,
        string $deliveryId
    ): void {
        $eventClass = $this->getEventClassForName($eventName);

        // Find repository if available in payload
        $repository = null;
        $fullName = $payload['repository']['full_name'] ?? null;
        if ($fullName) {
            $repository = GithubRepository::where('full_name', $fullName)->first();
        }

        // Check if this event type is allowed for this repository.
        // If allowed_event_types is set and not empty, only those events are processed.
        $allowedTypes = $repository?->allowed_event_types ?? null;
        $isBlocked = $allowedTypes !== null
            && count($allowedTypes) > 0
            && ! in_array($eventName, $allowedTypes, true);

        // Always dispatch WebhookReceivedEvent so the dedicated WebhookLogListener can record it.
        Event::dispatch(new WebhookReceivedEvent(
            $app,
            $installation,
            $eventName,
            $payload,
            $deliveryId,
            $repository?->id,
            $isBlocked
        ));

        if ($isBlocked) {
            Log::info("GitHub event '{$eventName}' not in allowed types for repository '{$fullName}'", [
                'app_id' => $app->id,
                'delivery_id' => $deliveryId,
            ]);

            return;
        }

        // Dispatch the specific event for downstream listeners
        Event::dispatch(new $eventClass(
            $app,
            $installation,
            $eventName,
            $payload,
            $deliveryId,
            $repository?->id,
            false
        ));

        Log::info("Dispatched {$eventClass} for {$eventName}", [
            'app_id' => $app->id,
            'installation_id' => $installation?->id,
            'delivery_id' => $deliveryId,
        ]);
    }
}
