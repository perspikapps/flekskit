<?php

namespace Modules\SynoPkgHub\Actions;

use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Jobs\ImportReleaseJob;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\SynoPkgTeamSettings;

/**
 * RequestReleaseImport Action
 *
 * The single gate every trigger of an import passes through: the GitHub
 * webhook, "Sync Releases"/"Trigger Import" in Filament, and the
 * `synopkghub:import` command all call this instead of dispatching
 * ImportReleaseJob themselves, so `watch_enabled` and the team's
 * prerelease policy are enforced in exactly one place.
 *
 * An explicit human action (a Filament button, the CLI) is meant to force
 * the import through regardless of those settings - they exist to filter
 * automatic webhook noise, not to block a deliberate request - so callers
 * bypass either gate explicitly rather than the gates being silently
 * skipped depending on which entry point happened to be used.
 */
class RequestReleaseImport
{
    /**
     * @param  array<string, mixed>|null  $releasePayload  Passed straight
     *                                                     through to ImportReleaseJob when already known (e.g. from a
     *                                                     webhook), so the job doesn't need to re-fetch it. Also supplies the
     *                                                     `prerelease` flag this gate checks; when omitted, the prerelease
     *                                                     gate is always considered non-blocking (there is nothing to gate on).
     * @return bool Whether the import was actually queued.
     */
    public function handle(
        PackageGitRepository $repository,
        string $releaseTag,
        string $triggeredBy,
        ?array $releasePayload = null,
        bool $bypassWatchGate = false,
        bool $bypassPrereleaseGate = false,
    ): bool {
        if (! $bypassWatchGate && ! $repository->watch_enabled) {
            Log::debug('SynoPkgHub: skipping import - watch disabled for repository', [
                'repository_id' => $repository->id,
                'team_id' => $repository->team_id,
                'tag' => $releaseTag,
            ]);

            return false;
        }

        $isPrerelease = (bool) ($releasePayload['prerelease'] ?? false);

        if (! $bypassPrereleaseGate && $isPrerelease) {
            $settings = SynoPkgTeamSettings::where('team_id', $repository->team_id)->first();

            if (! $settings?->allow_prerelease) {
                Log::debug('SynoPkgHub: skipping pre-release - allow_prerelease is false for team', [
                    'team_id' => $repository->team_id,
                    'tag' => $releaseTag,
                ]);

                return false;
            }
        }

        ImportReleaseJob::dispatch($repository->id, $releaseTag, $triggeredBy, $releasePayload);

        return true;
    }
}
