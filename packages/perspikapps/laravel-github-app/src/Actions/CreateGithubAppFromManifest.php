<?php

/**
 * CreateGithubAppFromManifest Action
 *
 * @description Completes the GitHub App manifest flow by exchanging the
 *              one-time code GitHub redirected back with for the newly
 *              created App's full credentials, then persists them as a
 *              `GithubApp` record.
 *
 *              See: https://docs.github.com/en/apps/sharing-github-apps/registering-a-github-app-from-a-manifest
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Enums\SyncStatus;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

class CreateGithubAppFromManifest
{
    /**
     * Exchange the manifest conversion code for the created App's credentials
     * and store them as a new `GithubApp` record.
     *
     * @param  string  $code  The one-time code GitHub appended to the redirect_url.
     *
     * @throws Exception When the conversion request fails or returns an unexpected payload.
     */
    public function handle(string $code): GithubApp
    {
        $response = Http::post("https://api.github.com/app-manifests/{$code}/conversions");

        if (! $response->successful()) {
            Log::error('GitHub App manifest conversion failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            throw new Exception('CreateGithubAppFromManifest.handle: Failed to convert manifest code: '.$response->body());
        }

        $data = $response->json();

        if (! is_array($data) || empty($data['id']) || empty($data['pem'])) {
            throw new Exception('CreateGithubAppFromManifest.handle: Unexpected response from GitHub app-manifests conversion endpoint');
        }

        return GithubApp::updateOrCreate(
            ['id' => (int) $data['id']],
            [
                'name' => $data['name'] ?? null,
                'slug' => $data['slug'] ?? null,
                'client_id' => $data['client_id'] ?? null,
                'client_secret' => $data['client_secret'] ?? null,
                'webhook_secret' => $data['webhook_secret'] ?? null,
                'private_key' => $data['pem'],
                'permissions' => $data['permissions'] ?? [],
                'events' => $data['events'] ?? [],
                'is_active' => true,
                'sync_status' => SyncStatus::ActiveManual,
                'visibility' => 'private',
            ]
        );
    }
}
