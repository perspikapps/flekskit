<?php

/**
 * AuthorizeApp Action
 *
 * @description Action to authorize a GitHub App for a user and handle OAuth callbacks.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GitHubApp;
use Perspikapps\LaravelGithubApp\Models\GitHubInstallation;

class AuthorizeApp
{
    /**
     * Get the authorization URL for a GitHub App.
     *
     * @throws \Exception
     */
    public static function getAuthorizationUrl(int $appId, ?string $state = null, ?array $scopes = null, ?string $redirectUrl = null): string
    {
        $app = GitHubApp::find($appId);

        if (! $app) {
            throw new Exception('GitHub App not found');
        }

        return $app->getAuthorizationUrl($state, $scopes, $redirectUrl);
    }

    /**
     * Handle the OAuth callback and exchange the code for an access token.
     *
     * @throws \Exception
     */
    public static function handleCallback(string $code, int $appId, ?int $userId = null, array $metadata = []): GitHubInstallation
    {
        $app = GitHubApp::find($appId);

        if (! $app) {
            throw new Exception('GitHub App not found');
        }

        // Exchange code for access token
        $response = Http::asForm()->post(config('github-app.oauth.token_url'), [
            'client_id' => $app->client_id,
            'client_secret' => $app->getClientSecretDecrypted(),
            'code' => $code,
        ]);

        if (! $response->successful()) {
            Log::error('GitHub OAuth token exchange failed', [
                'app_id' => $appId,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            throw new Exception('Failed to exchange code for token: '.$response->body());
        }

        $tokenData = $response->json();

        if (! isset($tokenData['access_token'])) {
            Log::error('GitHub OAuth token exchange failed - no access token in response', [
                'app_id' => $appId,
                'response' => $tokenData,
            ]);
            throw new Exception('Access token not found in response');
        }

        // Get installation details from GitHub
        $userResponse = Http::withToken($tokenData['access_token'])
            ->get('https://api.github.com/user');

        if (! $userResponse->successful()) {
            Log::error('Failed to fetch GitHub user data', [
                'app_id' => $appId,
                'status' => $userResponse->status(),
                'response' => $userResponse->body(),
            ]);
        }

        $userData = $userResponse->json();

        // Calculate token expiration
        $expiresAt = null;
        if (isset($tokenData['expires_in'])) {
            $expiresAt = now()->addSeconds($tokenData['expires_in']);
        }

        // Create or update the installation record
        return GitHubInstallation::updateOrCreate(
            [
                'github_app_id' => $app->id,
                'user_id' => $userId,
            ],
            [
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'] ?? null,
                'token_expires_at' => $expiresAt,
                'target_type' => 'user',
                'target_id' => $userData['id'] ?? null,
                'metadata' => $metadata,
                'status' => 'active',
                'installed_at' => now(),
            ]
        );
    }

    /**
     * Refresh an expired token.
     *
     * @throws \Exception
     */
    public static function refreshToken(int $installationId): GitHubInstallation
    {
        $installation = GitHubInstallation::find($installationId);

        if (! $installation) {
            throw new Exception('GitHub Installation not found');
        }

        if (! $installation->refresh_token) {
            throw new Exception('No refresh token available');
        }

        $app = $installation->app;

        // Exchange refresh token for a new access token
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
            throw new Exception('Failed to refresh token: '.$response->body());
        }

        $tokenData = $response->json();

        if (! isset($tokenData['access_token'])) {
            throw new Exception('Access token not found in response');
        }

        // Calculate token expiration
        $expiresAt = null;
        if (isset($tokenData['expires_in'])) {
            $expiresAt = now()->addSeconds($tokenData['expires_in']);
        }

        // Update the installation record
        $installation->access_token = $tokenData['access_token'];
        $installation->refresh_token = $tokenData['refresh_token'] ?? $installation->refresh_token;
        $installation->token_expires_at = $expiresAt;
        $installation->save();

        return $installation;
    }
}
