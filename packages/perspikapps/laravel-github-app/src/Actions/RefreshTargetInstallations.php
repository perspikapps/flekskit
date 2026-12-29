<?php

/**
 * RefreshTargetInstallations Action
 *
 * @description Fetches the current list of GitHub App installations for a given
 *              GithubTarget (authorised GitHub user/org) from the GitHub API and
 *              synchronises the local GithubAppInstallation records.
 *
 *              Requires the target to have a valid OAuth access token.
 *              Falls back gracefully (logs a warning) when the token is missing or
 *              the API call fails.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class RefreshTargetInstallations
{
    /**
     * Synchronise local GithubAppInstallation records with the GitHub API.
     *
     * @param  GithubTarget  $target  The authorised target whose installations to refresh.
     * @return array<int, int> IDs of the installations GitHub confirms for this target.
     */
    public function handle(GithubTarget $target): array
    {
        $accessToken = $target->access_token;

        if (! $accessToken) {
            Log::warning('RefreshTargetInstallations: no access token for target', [
                'target_id' => $target->id,
            ]);

            return [];
        }

        try {
            $installations = $this->fetchInstallations($accessToken);
        } catch (\Throwable $e) {
            Log::warning('RefreshTargetInstallations: GitHub API error', [
                'target_id' => $target->id,
                'error' => $e->getMessage(),
            ]);

            return [];
        }

        foreach ($installations as $data) {
            $installationId = (int) ($data['id'] ?? 0);

            if (! $installationId) {
                continue;
            }

            $account = $data['account'] ?? [];
            $status = empty($data['suspended_at']) ? 'active' : 'suspended';
            $targetLogin = $account['login'] ?? null;
            // An organisation's installation stays linked to the organisation, not to the member who connected.
            $targetId = isset($account['id'])
                ? app(ResolveAccountTarget::class)->handle($target->app_id, $account, $target->owner_id)->id
                : $target->id;

            $existing = GithubAppInstallation::withTrashed()->where('id', $installationId)->first();

            if ($existing) {
                // Restore soft-deleted record if needed and update non-timestamp fields;
                // preserve the original installed_at to avoid overwriting historical data.
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->fill([
                    'target_id' => $targetId,
                    'target_login' => $targetLogin,
                    'status' => $status,
                    'metadata' => [
                        'permissions' => $data['permissions'] ?? [],
                        'events' => $data['events'] ?? [],
                    ],
                ])->save();
            } else {
                GithubAppInstallation::create([
                    'id' => $installationId,
                    'target_id' => $targetId,
                    'target_login' => $targetLogin,
                    'status' => $status,
                    'installed_at' => Date::now(),
                    'metadata' => [
                        'permissions' => $data['permissions'] ?? [],
                        'events' => $data['events'] ?? [],
                    ],
                ]);
            }
        }

        Log::info('RefreshTargetInstallations: synced installations', [
            'target_id' => $target->id,
            'count' => count($installations),
        ]);

        return array_map(fn (array $data): int => (int) ($data['id'] ?? 0), $installations);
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
        $installations = [];
        $page = 1;

        do {
            $response = Http::withToken($accessToken)
                ->withHeaders(['Accept' => 'application/vnd.github+json'])
                ->timeout(15)
                ->get('https://api.github.com/user/installations', ['per_page' => 100, 'page' => $page]);

            if (! $response->successful()) {
                throw new \RuntimeException(
                    "GitHub API responded with HTTP {$response->status()}: {$response->body()}"
                );
            }

            $batch = $response->json('installations', []);
            $installations = array_merge($installations, $batch);
            $page++;
        } while (count($batch) === 100);

        return $installations;
    }
}
