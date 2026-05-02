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
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;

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

        // Find repository if available in payload
        $repository = null;
        $fullName = $payload['repository']['full_name'] ?? null;
        if ($fullName) {
            $repository = GithubRepository::where('full_name', $fullName)->first();
        }

        // Check if this event type is blocked for this repository
        $isBlocked = $repository !== null
            && in_array($eventName, $repository->blocked_event_types ?? [], true);

        // Log the webhook event
        try {
            GithubWebhookLog::create([
                'app_id' => $app->id,
                'installation_id' => $installation?->id,
                'repository_id' => $repository?->id,
                'event_type' => $eventName,
                'delivery_id' => $deliveryId,
                'payload' => $payload,
                'is_blocked' => $isBlocked,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to log GitHub webhook event', ['error' => $e->getMessage()]);
        }

        if ($isBlocked) {
            Log::info("GitHub event '{$eventName}' blocked for repository '{$fullName}'", [
                'app_id' => $app->id,
                'delivery_id' => $deliveryId,
            ]);

            return;
        }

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
