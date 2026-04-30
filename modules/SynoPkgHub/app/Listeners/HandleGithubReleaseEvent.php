<?php

/**
 * HandleGithubReleaseEvent Listener
 *
 * @description Handles GitHub release events by matching the repository to a declared
 *              GithubProject and processing the release if the tenant matches.
 */

namespace Modules\SynoPkgHub\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Actions\HandleRelease;
use Modules\SynoPkgHub\Models\GithubProject;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;

class HandleGithubReleaseEvent
{
    /**
     * Handle the event.
     */
    public function handle(ReleaseEvent $event): void
    {
        $fullName = $event->payload['repository']['full_name'] ?? null;

        if (! $fullName) {
            Log::warning('SynoPkgHub: release event missing repository full_name', [
                'delivery_id' => $event->deliveryId,
            ]);

            return;
        }

        $project = GithubProject::where('full_name', $fullName)->first();

        if (! $project) {
            Log::debug('SynoPkgHub: no GithubProject found for repository', [
                'full_name' => $fullName,
            ]);

            return;
        }

        $tenantId = $event->installation?->tenant_id;

        if ((int) $tenantId !== (int) $project->team_id) {
            Log::warning('SynoPkgHub: tenant mismatch for release event', [
                'full_name' => $fullName,
                'installation_tenant_id' => $tenantId,
                'project_team_id' => $project->team_id,
            ]);

            return;
        }

        $releaseData = $event->payload['release'] ?? [];

        (new HandleRelease)->handle($project, $releaseData);
    }
}
