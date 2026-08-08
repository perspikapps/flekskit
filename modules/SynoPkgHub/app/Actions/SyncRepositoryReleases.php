<?php

namespace Modules\SynoPkgHub\Actions;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Exceptions\GithubFetchException;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Throwable;

/**
 * SyncRepositoryReleases Action ("Sync Releases" phase)
 *
 * GitHub-only read: lists every release tag for a repository and declares a
 * Package/Version row for each one that doesn't already have an spk asset
 * recorded - no files are downloaded here. Writes one ImportLog per tag
 * (type=sync_release): "successful" when a version was declared/updated,
 * "skipped" when the tag already has an spk asset recorded. A release whose
 * .spk upload finishes after this ran (or after an earlier sync found it
 * empty) is re-declared, not skipped forever, since only tags with a
 * confirmed asset count as done. Versions with at least one .spk asset are
 * then queued for the separate "Import Packages" phase (ImportPackageJob),
 * which downloads/extracts the actual build files.
 *
 * Independent of the repository's automated watch_enabled toggle - used for
 * both the on-demand "Sync Releases" action and the auto-sync triggered
 * right after a repository is declared.
 */
class SyncRepositoryReleases
{
    /**
     * @return array{queued: int, skipped: int, missing_tags: array<int, string>}
     */
    public function handle(PackageGitRepository $repository, string $triggeredBy = 'manual'): array
    {
        $parsed = parse_url($repository->url);
        $githubPath = ltrim($parsed['path'] ?? '', '/');

        if (! $githubPath) {
            throw new GithubFetchException('Invalid repository URL');
        }

        $response = Http::withHeaders(['Accept' => 'application/vnd.github+json'])
            ->get("https://api.github.com/repos/{$githubPath}/releases");

        if ($response->failed()) {
            throw new GithubFetchException('Failed to fetch releases from GitHub');
        }

        // A tag only counts as "known" once it actually has an spk asset
        // attached (missing=false) - a tag declared earlier with no asset
        // yet (e.g. a release whose .spk upload finished after the webhook/
        // sync ran) must keep being re-checked, not skipped forever.
        $completedTags = Version::whereHas('package', function ($q) use ($repository) {
            $q->where('github_repository_id', $repository->id);
        })->where('missing', false)->limit(1000)->pluck('version')->unique();

        $queuedTags = [];
        $skipped = 0;

        foreach ($response->json() ?? [] as $release) {
            $tag = $release['tag_name'] ?? null;

            if (! $tag) {
                continue;
            }

            if ($completedTags->contains($tag)) {
                $this->logSync($repository, $tag, $triggeredBy, ImportStatus::Skipped);
                $skipped++;

                continue;
            }

            $spkCount = $this->declareVersion($repository, $githubPath, $tag, $release);

            $this->logSync($repository, $tag, $triggeredBy, ImportStatus::Successful, $spkCount);

            if ($spkCount > 0) {
                // The app's default queue connection is 'sync', so dispatch()
                // runs ImportPackage inline and can throw (network hiccup,
                // GitHub rate limit, bad asset). ImportPackage already writes
                // its own failed ImportLog before rethrowing - catch here so
                // one bad release doesn't abort every other tag in this sync.
                try {
                    ImportPackageJob::dispatch($repository->team_id, $tag, $repository->url, $triggeredBy);
                    $queuedTags[] = $tag;
                } catch (Throwable $e) {
                    Log::warning('SynoPkgHub: import_package phase failed for release tag, continuing sync', [
                        'repository_id' => $repository->id,
                        'tag' => $tag,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return [
            'queued' => count($queuedTags),
            'skipped' => $skipped,
            'missing_tags' => $queuedTags,
        ];
    }

    /**
     * Declare the Package/Version rows for a release tag not seen before.
     * Returns the number of valid (non-debug) .spk assets found on it.
     */
    private function declareVersion(PackageGitRepository $repository, string $githubPath, string $tag, array $release): int
    {
        $package = Package::updateOrCreate(
            ['package' => $githubPath, 'github_repository_id' => $repository->id],
            [
                'name' => $release['name'] ?? basename($githubPath),
                'url' => "https://github.com/{$githubPath}",
                'description' => $release['body'] ?? null,
            ]
        );

        $assets = $release['assets'] ?? [];
        $spkAssets = collect($assets)->filter(fn (array $asset) => ImportPackage::isValidSpkAsset($asset['name'] ?? ''));

        Version::updateOrCreate(
            ['package_id' => $package->id, 'version' => $tag],
            [
                'upstream_version' => $tag,
                'changelog' => $release['body'] ?? '',
                'insert_date' => now(),
                'missing' => $spkAssets->isEmpty(),
                'spk_download_url' => $spkAssets->first()['browser_download_url'] ?? null,
            ]
        );

        return $spkAssets->count();
    }

    private function logSync(
        PackageGitRepository $repository,
        string $tag,
        string $triggeredBy,
        ImportStatus $status,
        int $spkCount = 0,
    ): void {
        ImportLog::create([
            'github_repository_id' => $repository->id,
            'team_id' => $repository->team_id,
            'release_tag' => $tag,
            'triggered_by' => $triggeredBy,
            'type' => ImportLogType::SyncRelease,
            'status' => $status,
            'packages_found' => $spkCount,
            'builds_created' => 0,
            'missing_flag' => $status === ImportStatus::Successful && $spkCount === 0,
            'error_message' => null,
        ]);
    }
}
