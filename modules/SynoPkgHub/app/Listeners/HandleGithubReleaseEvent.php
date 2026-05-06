<?php

/**
 * HandleGithubReleaseEvent Listener
 *
 * @description Handles GitHub release events by matching the repository to a declared
 *              GithubRepository and processing the release if the tenant matches.
 */

namespace Modules\SynoPkgHub\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Actions\HandleRelease;
use Perspikapps\LaravelGithubApp\Events\ReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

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

        $project = GithubRepository::where('full_name', $fullName)->first();

        if (! $project) {
            Log::debug('SynoPkgHub: no GithubRepository found for repository', [
                'full_name' => $fullName,
            ]);

            return;
        }

        $tenantId = $event->installation?->tenant_id;

        if ((int) $tenantId !== (int) $project->tenant_id) {
            Log::warning('SynoPkgHub: tenant mismatch for release event', [
                'full_name' => $fullName,
                'installation_tenant_id' => $tenantId,
                'project_tenant_id' => $project->tenant_id,
            ]);

            return;
        }

        $releaseData = $event->payload['release'] ?? [];

        (new HandleRelease)->handle($project, $releaseData);
    }
}
