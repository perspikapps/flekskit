<?php

/**
 * RegisterInstallation Action
 *
 * @description Handles the GitHub App post-installation callback:
 *                /github-app/register?installation_id=xxxxx&setup_action=install
 *
 *              GitHub redirects the user to this URL after they install the App
 *              through the GitHub Marketplace or the App's installation page.
 *              This action creates (or restores) the GithubAppInstallation record and
 *              links it to the correct tenant via the GithubTarget that was previously
 *              created during OAuth authorisation.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Exception;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Concerns\BuildsGithubJwt;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class RegisterInstallation
{
    use BuildsGithubJwt;

    /**
     * Create or update a GithubAppInstallation record from a GitHub post-install callback.
     *
     * When a GitHub App is installed, GitHub redirects the installer to
     * `{setup_url}?installation_id={id}&setup_action=install`.  This action
     * resolves the matching GithubTarget (if any) and persists the installation.
     *
     * @param  int  $installationId  The GitHub installation ID from the query string.
     * @param  string  $setupAction  The setup action from the query string ("install" | "update").
     * @param  int|null  $appId  Optional: the GitHub App ID to scope the lookup.
     *
     * @throws Exception
     */
    public function handle(int $installationId, string $setupAction = 'install', ?int $appId = null): GithubAppInstallation
    {
        // Locate the installation via GitHub API if possible, otherwise fall back
        // to creating a minimal record so it can be refreshed later.
        $installation = GithubAppInstallation::withTrashed()
            ->where('id', $installationId)
            ->first();

        if ($installation && $installation->trashed()) {
            $installation->restore();
        }

        if (! $installation) {
            // Try to resolve the app via the access token approach
            $app = $appId ? GithubApp::find($appId) : GithubApp::first();

            if (! $app) {
                throw new Exception("RegisterInstallation: no GitHub App found (app_id={$appId})");
            }

            $installation = $this->createFromGithubApi($app, $installationId);
        }

        // Mark as active / update timestamp
        $installation->update([
            'status' => 'active',
            'installed_at' => $installation->installed_at ?? Date::now(),
        ]);

        Log::info('GitHub App installation registered', [
            'installation_id' => $installationId,
            'setup_action' => $setupAction,
        ]);

        return $installation;
    }

    /**
     * Fetch installation details from GitHub API and create a local record.
     *
     * Uses a JWT-signed request if the app has a private key configured;
     * falls back to a minimal record otherwise.
     */
    protected function createFromGithubApi(GithubApp $app, int $installationId): GithubAppInstallation
    {
        $installationData = $this->fetchInstallationFromApi($app, $installationId);

        $account = $installationData['account'] ?? [];
        $targetType = strtolower($account['type'] ?? 'user');
        $targetId = isset($account['id']) ? (int) $account['id'] : null;
        $targetLogin = $account['login'] ?? null;

        // Try to resolve the tenant from an existing GithubTarget
        $target = $targetId
            ? GithubTarget::where('app_id', $app->id)
                ->where('id', $targetId)
                ->first()
            : null;

        return GithubAppInstallation::create([
            'id' => $installationId,
            'target_id' => $targetId,
            'target_login' => $targetLogin,
            'status' => 'active',
            'installed_at' => Date::now(),
            'metadata' => [
                'permissions' => $installationData['permissions'] ?? [],
                'events' => $installationData['events'] ?? [],
            ],
        ]);
    }

    /**
     * Call the GitHub API to retrieve a single installation's details.
     * Returns an empty array if the request fails or no private key is available.
     *
     * @return array<string, mixed>
     */
    protected function fetchInstallationFromApi(GithubApp $app, int $installationId): array
    {
        $privateKey = $app->getPrivateKeyDecrypted();

        if (! $privateKey || ! $app->id) {
            return [];
        }

        try {
            $jwt = $this->buildJwt((int) $app->id, $privateKey);

            $response = Http::withToken($jwt, 'Bearer')
                ->withHeaders(['Accept' => 'application/vnd.github+json'])
                ->timeout(10)
                ->get("https://api.github.com/app/installations/{$installationId}");

            if ($response->successful()) {
                return $response->json() ?? [];
            }

            Log::warning('GitHub API: failed to fetch installation', [
                'installation_id' => $installationId,
                'status' => $response->status(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('GitHub API: exception while fetching installation', [
                'installation_id' => $installationId,
                'error' => $e->getMessage(),
            ]);
        }

        return [];
    }
}
