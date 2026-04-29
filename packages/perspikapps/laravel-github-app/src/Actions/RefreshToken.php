<?php

declare(strict_types=1);

/**
 * RefreshToken Action
 *
 * @description Action to refresh an expired GitHub installation token.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

class RefreshToken
{
    /**
     * Refresh an expired token for a GitHub installation.
     *
     * @throws Exception
     */
    public function handle(int $installationId): GithubAppInstall
    {
        $installation = GithubAppInstall::find($installationId);
        if (! $installation) {
            throw new Exception('RefreshToken.handle: GitHub Installation not found');
        }
        if (! $installation->refresh_token) {
            throw new Exception('RefreshToken.handle: No refresh token available');
        }
        $app = $installation->app;
        $response = Http::asForm()->post(config('github-app.oauth.token_url'), [
            'client_id' => $app->client_id,
            'client_secret' => $app->getClientSecretDecrypted(),
            'grant_type' => 'refresh_token',
            'refresh_token' => $installation->getRefreshTokenDecrypted(),
        ]);
        if (! $response->successful()) {
            Log::error('GitHub OAuth token refresh failed', [
                'installation_id' => $installationId,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            throw new Exception('RefreshToken.handle: Failed to refresh token: '.$response->body());
        }
        $tokenData = $response->json();
        if (! isset($tokenData['access_token'])) {
            throw new Exception('RefreshToken.handle: Access token not found in response');
        }
        $expiresAt = null;
        if (isset($tokenData['expires_in'])) {
            $expiresAt = now()->addSeconds($tokenData['expires_in']);
        }
        $installation->access_token = $tokenData['access_token'];
        $installation->refresh_token = $tokenData['refresh_token'] ?? $installation->refresh_token;
        $installation->token_expires_at = $expiresAt;
        $installation->save();

        return $installation;
    }
}
