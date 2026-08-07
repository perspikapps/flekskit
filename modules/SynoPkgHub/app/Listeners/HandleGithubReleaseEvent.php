<?php

/**
 * HandleGithubReleaseEvent Listener
 *
 * @description Handles GitHub release events by matching the repository URL to declared
 *              GithubRepository records and dispatching ImportPackageJob for each tenant
 *              that has declared the repository (respecting per-tenant pre-release setting).
 */

namespace Modules\SynoPkgHub\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\SynoPkgTeamSettings;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;

/**
 * Listener for the GithubReleaseEvent.
 *
 * Only reacts to "published" actions. Skips pre-releases unless the team
 * has enabled allow_prerelease in their SynoPkgTeamSettings.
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
        $isPrerelease = (bool) ($event->payload['release']['prerelease'] ?? false);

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
            if (! $repository->watch_enabled) {
                Log::debug('SynoPkgHub: skipping webhook import - watch disabled for repository', [
                    'repository_id' => $repository->id,
                    'team_id' => $repository->team_id,
                    'tag' => $releaseTag,
                ]);

                continue;
            }

            if ($isPrerelease) {
                $settings = SynoPkgTeamSettings::where('team_id', $repository->team_id)->first();

                if (! $settings?->allow_prerelease) {
                    Log::debug('SynoPkgHub: skipping pre-release for team (allow_prerelease is false)', [
                        'team_id' => $repository->team_id,
                        'tag' => $releaseTag,
                    ]);

                    continue;
                }
            }

            // The app's default queue connection is 'sync', so dispatch() runs
            // ImportPackage inline and can throw - catch here so one team's
            // failed import doesn't stop the release from reaching the other
            // teams that also declared this repository.
            try {
                ImportPackageJob::dispatch($repository->team_id, $releaseTag, $repositoryUrl, 'webhook');
            } catch (\Throwable $e) {
                Log::warning('SynoPkgHub: webhook import_package phase failed, continuing for other teams', [
                    'repository_id' => $repository->id,
                    'team_id' => $repository->team_id,
                    'tag' => $releaseTag,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
