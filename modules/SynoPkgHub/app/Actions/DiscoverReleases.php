<?php

namespace Modules\SynoPkgHub\Actions;

use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Enums\VersionStatus;
use Modules\SynoPkgHub\Exceptions\GithubFetchException;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;

/**
 * DiscoverReleases Action
 *
 * GitHub-only read: lists every release tag for a repository and, for each
 * one that hasn't already been fully imported, requests an import via
 * RequestReleaseImport. Writes no Package/Version rows itself - that's
 * ImportRelease's job alone - it only decides *which* tags still need one.
 *
 * A tag is only skipped once its Version has reached VersionStatus::Imported.
 * Missing (no asset yet) and Failed (asset existed but couldn't be parsed)
 * are both re-requested on every discovery pass, since either can resolve
 * itself later (an .spk uploaded after the release was created, a
 * transient download failure).
 *
 * Used for both the on-demand "Sync Releases" action and the auto-sync
 * triggered right after a repository is declared. As an explicit
 * human-initiated action, it bypasses the watch/prerelease gates in
 * RequestReleaseImport - those exist to filter automatic webhook noise,
 * not a deliberate sync click.
 */
class DiscoverReleases
{
    /**
     * @return array{queued: int, skipped: int, requested_tags: array<int, string>}
     *
     * @throws GithubFetchException
     */
    public function handle(PackageGitRepository $repository, string $triggeredBy = 'manual'): array
    {
        $githubPath = ltrim(parse_url($repository->url, PHP_URL_PATH) ?? '', '/');

        if (! $githubPath) {
            throw new GithubFetchException('Invalid repository URL');
        }

        $response = Http::withHeaders(['Accept' => 'application/vnd.github+json'])
            ->get("https://api.github.com/repos/{$githubPath}/releases");

        if ($response->failed()) {
            $this->logDiscovery($repository, null, $triggeredBy, ImportStatus::Failed, 'Failed to fetch releases from GitHub');

            throw new GithubFetchException('Failed to fetch releases from GitHub');
        }

        $package = Package::where('github_repository_id', $repository->id)->where('package', $githubPath)->first();

        $requestedTags = [];
        $skipped = 0;

        foreach ($response->json() ?? [] as $release) {
            $tag = $release['tag_name'] ?? null;

            if (! $tag) {
                continue;
            }

            // Eloquent's value() still hydrates a (partial) model, so the
            // `status` cast still applies here - this is a VersionStatus
            // enum instance, not the raw string column value.
            $status = $package ? Version::where('package_id', $package->id)->where('version', $tag)->value('status') : null;

            if ($status === VersionStatus::Imported) {
                $this->logDiscovery($repository, $tag, $triggeredBy, ImportStatus::Skipped);
                $skipped++;

                continue;
            }

            $queued = (new RequestReleaseImport)->handle(
                $repository,
                $tag,
                $triggeredBy,
                $release,
                bypassWatchGate: true,
                bypassPrereleaseGate: true,
            );

            $this->logDiscovery($repository, $tag, $triggeredBy, $queued ? ImportStatus::Successful : ImportStatus::Skipped);

            if ($queued) {
                $requestedTags[] = $tag;
            } else {
                $skipped++;
            }
        }

        return [
            'queued' => count($requestedTags),
            'skipped' => $skipped,
            'requested_tags' => $requestedTags,
        ];
    }

    private function logDiscovery(
        PackageGitRepository $repository,
        ?string $tag,
        string $triggeredBy,
        ImportStatus $status,
        ?string $errorMessage = null,
    ): void {
        ImportLog::create([
            'github_repository_id' => $repository->id,
            'team_id' => $repository->team_id,
            'release_tag' => $tag,
            'triggered_by' => $triggeredBy,
            'type' => ImportLogType::SyncRelease,
            'status' => $status,
            'packages_found' => 0,
            'builds_created' => 0,
            'missing_flag' => false,
            'error_message' => $errorMessage,
        ]);
    }
}
