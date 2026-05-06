<?php

/**
 * RefreshTargetInstallations Action
 *
 * @description Fetches the current list of GitHub App installations for a given
 *              GithubTarget (authorised GitHub user/org) from the GitHub API and
 *              synchronises the local GithubInstallation records.
 *
 *              Requires the target to have a valid OAuth access token.
 *              Falls back gracefully (logs a warning) when the token is missing or
 *              the API call fails.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GithubRepositorySyncRequested;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class RefreshTargetInstallations
{
    /**
     * Synchronise local GithubInstallation records with the GitHub API.
     *
     * @param  GithubTarget  $target  The authorised target whose installations to refresh.
     */
    public function handle(GithubTarget $target): void
    {
        $accessToken = $target->access_token;

        if (! $accessToken) {
            Log::warning('RefreshTargetInstallations: no access token for target', [
                'target_id' => $target->id,
                'github_target_id' => $target->id,
            ]);

            return;
        }

        try {
            $installations = $this->fetchInstallations($accessToken);
        } catch (\Throwable $e) {
            Log::warning('RefreshTargetInstallations: GitHub API error', [
                'target_id' => $target->id,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        foreach ($installations as $data) {
            $installationId = (int) ($data['id'] ?? 0);
            $appId = (int) ($data['app_id'] ?? 0);

            if (! $installationId || ! $appId) {
                continue;
            }

            $account = $data['account'] ?? [];
            $targetType = strtolower($account['type'] ?? 'user');
            $targetId = isset($account['id']) ? (int) $account['id'] : null;
            $targetLogin = $account['login'] ?? null;

            $existing = GithubInstallation::withTrashed()->where('id', $installationId)->first();

            if ($existing) {
                // Restore soft-deleted record if needed and update non-timestamp fields;
                // preserve the original installed_at to avoid overwriting historical data.
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->fill([
                    'app_id' => $appId,
                    'tenant_id' => $target->tenant_id,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                    'github_target_id' => $targetId,
                    'target_login' => $targetLogin,
                    'status' => 'active',
                    'metadata' => [
                        'permissions' => $data['permissions'] ?? [],
                        'events' => $data['events'] ?? [],
                    ],
                ])->save();

                GithubRepositorySyncRequested::dispatch($existing);
            } else {
                $newInstallation = GithubInstallation::create([
                    'id' => $installationId,
                    'app_id' => $appId,
                    'tenant_id' => $target->tenant_id,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                    'github_target_id' => $targetId,
                    'target_login' => $targetLogin,
                    'status' => 'active',
                    'installed_at' => Date::now(),
                    'metadata' => [
                        'permissions' => $data['permissions'] ?? [],
                        'events' => $data['events'] ?? [],
                    ],
                ]);

                GithubRepositorySyncRequested::dispatch($newInstallation);
            }
        }

        Log::info('RefreshTargetInstallations: synced installations', [
            'target_id' => $target->id,
            'count' => count($installations),
        ]);
    }

    /**
     * Retrieve the list of app installations accessible to the authenticated user.
     *
     * @param  string  $accessToken  GitHub OAuth access token.
     * @return array<int, array<string, mixed>>
     *
     * @throws \RuntimeException
     */
    protected function fetchInstallations(string $accessToken): array
    {
        $response = Http::withToken($accessToken)
            ->withHeaders(['Accept' => 'application/vnd.github+json'])
            ->timeout(15)
            ->get('https://api.github.com/user/installations');

        if (! $response->successful()) {
            throw new \RuntimeException(
                "GitHub API responded with HTTP {$response->status()}: {$response->body()}"
            );
        }

        return $response->json('installations', []);
    }
}
