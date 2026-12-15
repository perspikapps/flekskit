<?php

namespace Modules\KlickSplit\Actions;

use Illuminate\Validation\ValidationException;
use Modules\KlickSplit\Models\Monorepo;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * RegisterMonorepo Action
 *
 * Registers a GitHub repository, reachable through a GitHub App installation,
 * as a team's monorepo.
 */
class RegisterMonorepo
{
    /**
     * @param  int  $teamId  Owning team (tenant).
     * @param  int  $githubRepositoryId  GithubRepository to use as the monorepo.
     * @param  array{branch?: string, auto_split?: bool, split_tags?: bool, auto_merge_back?: bool, enabled?: bool}  $settings
     *
     * @throws ValidationException When the repository is unknown, not installed, or already registered.
     */
    public function handle(int $teamId, int $githubRepositoryId, array $settings = []): Monorepo
    {
        $repository = GithubRepository::find($githubRepositoryId);

        if (! $repository?->installation) {
            throw ValidationException::withMessages([
                'github_repository_id' => 'The repository is not reachable through a GitHub App installation.',
            ]);
        }

        if (Monorepo::where('team_id', $teamId)->where('github_repository_id', $githubRepositoryId)->exists()) {
            throw ValidationException::withMessages([
                'github_repository_id' => 'This repository is already registered as a monorepo.',
            ]);
        }

        return Monorepo::create(array_merge(
            ['branch' => 'main'],
            array_intersect_key($settings, array_flip(['branch', 'auto_split', 'split_tags', 'auto_merge_back', 'enabled'])),
            ['team_id' => $teamId, 'github_repository_id' => $githubRepositoryId],
        ));
    }
}
