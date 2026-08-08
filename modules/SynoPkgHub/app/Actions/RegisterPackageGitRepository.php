<?php

namespace Modules\SynoPkgHub\Actions;

use Modules\SynoPkgHub\Models\PackageGitRepository;
use Perspikapps\LaravelGithubApp\Models\GithubRepository as GithubAppRepository;

/**
 * RegisterPackageGitRepository Action
 *
 * Declares (or re-declares) a team's tracking of a GitHub App-connected
 * repository. Idempotent per (team_id, github_repository_id) so re-submitting
 * the create form — e.g. only to flip watch_enabled — never duplicates the
 * declaration.
 */
class RegisterPackageGitRepository
{
    public function handle(
        int $teamId,
        int $githubRepositoryId,
        ?string $displayName,
        bool $watchEnabled = true,
    ): PackageGitRepository {
        $githubRepo = GithubAppRepository::findOrFail($githubRepositoryId);
        $url = $githubRepo->url ?: "https://github.com/{$githubRepo->full_name}";

        return PackageGitRepository::updateOrCreate(
            ['team_id' => $teamId, 'github_repository_id' => $githubRepositoryId],
            [
                'url' => $url,
                'name' => $displayName ?: ($githubRepo->name ?? $githubRepo->full_name),
                'watch_enabled' => $watchEnabled,
            ]
        );
    }
}
