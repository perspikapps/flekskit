<?php

/**
 * HandleGithubReleaseEvent Listener
 *
 * @description Handles GitHub release events by matching the repository URL to declared
 *              PackageGitRepository records and requesting an import for each tenant that
 *              has declared the repository, via RequestReleaseImport (which enforces the
 *              watch/pre-release gates).
 */

namespace Modules\SynoPkgHub\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Actions\RequestReleaseImport;
use Modules\SynoPkgHub\Enums\TriggeredBy;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;
use Throwable;

/**
 * Listener for the GithubReleaseEvent. Only reacts to "published" actions;
 * the watch_enabled and allow_prerelease gates are enforced by
 * RequestReleaseImport, not here.
 */
class HandleGithubReleaseEvent
{
    /**
     * Handle the event.
     */
    public function handle(GithubReleaseEvent $event): void
    {
        if ($event->action !== 'published') {
            return;
        }

        $fullName = $event->payload['repository']['full_name'] ?? null;

        if (! $fullName) {
            Log::warning('SynoPkgHub: release event missing repository full_name', [
                'delivery_id' => $event->deliveryId,
            ]);

            return;
        }

        $releaseTag = $event->payload['release']['tag_name'] ?? null;

        if (! $releaseTag) {
            Log::warning('SynoPkgHub: release event missing tag_name', [
                'delivery_id' => $event->deliveryId,
                'full_name' => $fullName,
            ]);

            return;
        }

        $repositoryUrl = "https://github.com/{$fullName}";

        $repositories = PackageGitRepository::where('url', $repositoryUrl)->get();

        if ($repositories->isEmpty()) {
            Log::warning('SynoPkgHub: no PackageGitRepository records found for release event', [
                'url' => $repositoryUrl,
                'tag' => $releaseTag,
            ]);

            return;
        }

        foreach ($repositories as $repository) {
            // The app's default queue connection is 'sync', so dispatch()
            // runs ImportRelease inline and can throw - catch here so one
            // team's failed import doesn't stop the release from reaching
            // the other teams that also declared this repository.
            try {
                (new RequestReleaseImport)->handle(
                    $repository,
                    $releaseTag,
                    TriggeredBy::Webhook->value,
                    $event->payload['release'] ?? null,
                );
            } catch (Throwable $e) {
                Log::warning('SynoPkgHub: webhook import_release phase failed, continuing for other teams', [
                    'repository_id' => $repository->id,
                    'team_id' => $repository->team_id,
                    'tag' => $releaseTag,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
