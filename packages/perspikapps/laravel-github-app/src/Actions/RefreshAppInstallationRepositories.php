<?php

/**
 * RefreshInstallationRepositories Action
 *
 * @description Fetches the current list of repositories accessible to a GitHub App
 *              installation from the GitHub API and synchronises the local
 *              GithubRepository records.
 *
 *              Requires an installation access token, which is obtained via a
 *              JWT-authenticated request to the GitHub API.  Falls back gracefully
 *              (logs a warning) when the private key is missing or the API call fails.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Concerns\BuildsGithubJwt;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class RefreshAppInstallationRepositories
{
    use BuildsGithubJwt;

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
            $accessToken = $this->getInstallationToken((int) $app->id, $privateKey, (int) $installation->id);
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
     * Obtain a short-lived installation access token from GitHub API.
     *
     * @param  int  $appId  GitHub numeric App ID.
     * @param  string  $privateKey  PEM-encoded RSA private key.
     * @param  int  $installationId  GitHub installation ID.
     * @return string Installation access token.
     *
     * @throws \RuntimeException
     */
    protected function getInstallationToken(int $appId, string $privateKey, int $installationId): string
    {
        $jwt = $this->buildJwt($appId, $privateKey);

        $response = Http::withToken($jwt, 'Bearer')
            ->withHeaders(['Accept' => 'application/vnd.github+json'])
            ->timeout(10)
            ->post("https://api.github.com/app/installations/{$installationId}/access_tokens");

        if (! $response->successful()) {
            throw new \RuntimeException(
                "GitHub API: failed to get installation token (HTTP {$response->status()})"
            );
        }

        $token = $response->json('token');

        if (! $token) {
            throw new \RuntimeException('GitHub API: installation token missing from response');
        }

        return $token;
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
