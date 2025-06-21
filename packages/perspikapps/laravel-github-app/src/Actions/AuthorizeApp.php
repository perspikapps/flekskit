<?php

/**
 * AuthorizeApp Action
 *
 * @description Action to authorize a GitHub App for a user and handle OAuth callbacks.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use App\Models\User;
use Exception;
use Perspikapps\LaravelGithubApp\Events\GithubAppEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

class AuthorizeApp
{
    /**
     * Handle the OAuth callback and exchange the code for an access token.
     * Uses the state parameter (registration token) to find the app being registered.
     *
     * @param  string  $state  Registration token from OAuth callback
     * @param  int|null  $userId
     *
     * @throws \Exception
     */
    public function handle(string $code, string $state, User $user, array $metadata = []): void
    {
        // Retrieve appId from session using the registration token (state)
        $registration = session()->get("github_app_registration_token:{$state}");
        if (! $registration || ! isset($registration['app_id'])) {
            throw new Exception('AuthorizeApp.handle: Invalid or expired registration token');
        }
        $appId = $registration['app_id'];

        $app = GithubApp::where('id', $appId)
            ->first();

        if (! $app) {
            throw new Exception('AuthorizeApp.handle: GitHub App not found');
        }

        // Exchange code for access token
        $response = \Illuminate\Support\Facades\Http::asForm()->post(config('github-app.oauth.token_url'), [
            'client_id' => $app->client_id,
            'client_secret' => $app->getClientSecretDecrypted(),
            'code' => $code,
        ]);

        if (! $response->successful()) {
            \Illuminate\Support\Facades\Log::error('GitHub OAuth token exchange failed', [
                'app_id' => $appId,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            throw new Exception('AuthorizeApp.handle: Failed to exchange code for token: '.$response->body());
        }

        // Parse the query string response body into an array
        $tokenData = [];
        parse_str($response->body(), $tokenData);

        if (! isset($tokenData['access_token'])) {
            \Illuminate\Support\Facades\Log::error('GitHub OAuth token exchange failed - no access token in response', [
                'app_id' => $appId,
                'response' => $tokenData,
            ]);
            throw new Exception('AuthorizeApp.handle: Access token not found in response');
        }

        // Get installation details from GitHub
        $userResponse = \Illuminate\Support\Facades\Http::withToken($tokenData['access_token'])
            ->get('https://api.github.com/user');

        if (! $userResponse->successful()) {
            \Illuminate\Support\Facades\Log::error('Failed to fetch GitHub user data', [
                'app_id' => $appId,
                'status' => $userResponse->status(),
                'response' => $userResponse->body(),
            ]);
        }

        $userData = $userResponse->json();

        // Calculate token expiration
        $expiresAt = null;
        if (isset($tokenData['expires_in'])) {
            // Ensure expires_in is an integer for addSeconds()
            $expiresAt = now()->addSeconds((int) $tokenData['expires_in']);
        }

        // Create or update the installation record
        $inst = GithubAppInstall::updateOrCreate(
            [
                'app_id' => $app->id,
                'user_id' => $user->id,
            ],
            [
                'app_id' => $app->id,
                'user_id' => $user->id,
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

        if ($inst) {
            GithubAppEvent::dispatch(
                $app,
                $inst,
                'install'
            );
        }
    }
}
