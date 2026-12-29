<?php

/**
 * RefreshInstallationRepositories Action
 *
 * @description Fetches the current list of repositories accessible to a GitHub App
 *              installation from the GitHub API and synchronises the local
 *              GithubRepository records.
 *
 *              Requires an installation access token, which is obtained via
 *              the CreateInstallationToken action.  Falls back gracefully
 *              (logs a warning) when the private key is missing or the API call fails.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class RefreshAppInstallationRepositories
{
    /**
     * Synchronise local GithubRepository records with the GitHub API for the
     * given installation.
     *
     * @param  GithubAppInstallation  $installation  The installation whose repos to sync.
     */
    public function handle(GithubAppInstallation $installation): void
    {
        $app = $installation->target?->app;

        if (! $app) {
            Log::warning('RefreshInstallationRepositories: no app found for installation', [
                'installation_id' => $installation->id,
            ]);

            return;
        }

        $privateKey = $app->getPrivateKeyDecrypted();

        if (! $privateKey || ! $app->id) {
            Log::warning('RefreshInstallationRepositories: private key not configured for app', [
                'app_id' => $app->id,
            ]);

            return;
        }

        try {
            $accessToken = app(CreateInstallationToken::class)->handle($installation);
            $repositories = $this->fetchRepositories($accessToken);
        } catch (\Throwable $e) {
            Log::warning('RefreshInstallationRepositories: GitHub API error', [
                'installation_id' => $installation->id,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        foreach ($repositories as $repoData) {
            $fullName = $repoData['full_name'] ?? null;

            if (! $fullName) {
                continue;
            }

            GithubRepository::withTrashed()->updateOrCreate(
                ['full_name' => $fullName, 'installation_id' => $installation->id],
                [
                    'installation_id' => $installation->id,
                    'name' => $repoData['name'] ?? null,
                    'description' => $repoData['description'] ?? null,
                    'url' => $repoData['html_url'] ?? null,
                    'deleted_at' => null,
                ]
            );
        }

        Log::info('RefreshInstallationRepositories: synced repositories', [
            'installation_id' => $installation->id,
            'count' => count($repositories),
        ]);
    }

    /**
     * Fetch all repositories accessible to the installation token.
     *
     * @param  string  $accessToken  Installation access token.
     * @return array<int, array<string, mixed>>
     *
     * @throws \RuntimeException
     */
    protected function fetchRepositories(string $accessToken): array
    {
        $repos = [];
        $page = 1;

        do {
            $response = Http::withToken($accessToken)
                ->withHeaders(['Accept' => 'application/vnd.github+json'])
                ->timeout(15)
                ->get('https://api.github.com/installation/repositories', [
                    'per_page' => 100,
                    'page' => $page,
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException(
                    "GitHub API responded with HTTP {$response->status()}: {$response->body()}"
                );
            }

            $batch = $response->json('repositories', []);
            $repos = array_merge($repos, $batch);
            $page++;
        } while (count($batch) === 100);

        return $repos;
    }
}
