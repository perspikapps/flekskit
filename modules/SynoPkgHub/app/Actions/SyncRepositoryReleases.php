<?php

namespace Modules\SynoPkgHub\Actions;

use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Exceptions\GithubFetchException;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;

/**
 * SyncRepositoryReleases Action
 *
 * Fetches all release tags for a repository from GitHub, determines which
 * ones have not yet been imported for the team, and dispatches an
 * ImportPackageJob for each missing tag. Used for the on-demand "Import"
 * action and the auto-import triggered right after a repository is
 * declared — independent of the repository's automated watch_enabled
 * toggle.
 */
class SyncRepositoryReleases
{
    /**
     * @return array{queued: int, missing_tags: array<int, string>}
     */
    public function handle(PackageGitRepository $repository, string $triggeredBy = 'manual'): array
    {
        $parsed = parse_url($repository->url);
        $path = ltrim($parsed['path'] ?? '', '/');

        if (! $path) {
            throw new GithubFetchException('Invalid repository URL');
        }

        $response = Http::withHeaders(['Accept' => 'application/vnd.github+json'])
            ->get("https://api.github.com/repos/{$path}/releases");

        if ($response->failed()) {
            throw new GithubFetchException('Failed to fetch releases from GitHub');
        }

        $remoteTags = collect($response->json())
            ->pluck('tag_name')
            ->filter()
            ->values();

        $importedTags = Version::whereHas('package', function ($q) use ($repository) {
            $q->where('github_repository_id', $repository->id);
        })->limit(1000)->pluck('version')->unique()->values();

        $missingTags = $remoteTags->diff($importedTags)->values();

        foreach ($missingTags as $tag) {
            ImportPackageJob::dispatch($repository->team_id, $tag, $repository->url, $triggeredBy);
        }

        return [
            'queued' => $missingTags->count(),
            'missing_tags' => $missingTags->all(),
        ];
    }
}
