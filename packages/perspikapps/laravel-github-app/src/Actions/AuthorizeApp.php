<?php

/**
 * AuthorizeApp Action
 *
 * @description Handles the GitHub OAuth callback: exchanges code for an access
 *              token and creates a GithubTarget record linking the authorised
 *              GitHub user/organisation to the local team (tenant).
 *
 *              OAuth authorisation does NOT create a GithubAppInstallation. That
 *              record is created later when GitHub sends an `installation.created`
 *              webhook, which is handled by InstallationEventListener.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GithubTargetUpdatedEvent;
use Perspikapps\LaravelGithubApp\GithubApp as GithubAppManager;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class AuthorizeApp
{
    /**
     * Handle the OAuth callback and exchange the code for an access token.
     * Uses the state parameter (registration token) to find the app being registered.
     *
     * Creates a GithubTarget (not a GithubAppInstallation) owned by the user.
     *
     * @param  string  $code  OAuth authorization code returned by GitHub
     * @param  string  $state  Registration token from OAuth callback
     * @param  Authenticatable  $user  Authenticated user who becomes the target's owner
     * @param  array  $metadata  Extra data stored on the GithubTarget
     *
     * @throws AuthorizationException When the app is not enabled for the tenant the user connects from.
     * @throws Exception
     */
    public function handle(string $code, string $state, Authenticatable $user, array $metadata = []): void
    {
        // Retrieve appId from session using the registration token (state), which works once
        $registration = session()->pull("github_app_registration_token:{$state}");
        if (! $registration || ! isset($registration['app_id'])) {
            throw new Exception('AuthorizeApp.handle: Invalid or expired registration token');
        }
        $appId = $registration['app_id'];

        $app = GithubApp::where('id', $appId)->first();

        if (! $app) {
            throw new Exception('AuthorizeApp.handle: GitHub App not found');
        }

        // Checked here, not when the link is made: administrators' screens list links to every app.
        $tenantModel = GithubAppManager::tenantModel();
        $tenant = $tenantModel ? $tenantModel::find($registration['tenant_id'] ?? null) : null;

        if (! GithubApp::visibleForTenant($tenant)->whereKey($app->id)->exists()) {
            throw new AuthorizationException('AuthorizeApp.handle: GitHub App not enabled for the tenant');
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
            throw new Exception('AuthorizeApp.handle: Failed to exchange code for token: '.$response->body());
        }

        // Parse the query string response body into an array
        $tokenData = [];
        parse_str($response->body(), $tokenData);

        if (! isset($tokenData['access_token'])) {
            Log::error('GitHub OAuth token exchange failed - no access token in response', [
                'app_id' => $appId,
                'response' => $tokenData,
            ]);
            throw new Exception('AuthorizeApp.handle: Access token not found in response');
        }

        // Get the authorised GitHub user's profile
        $userResponse = Http::withToken($tokenData['access_token'])
            ->get('https://api.github.com/user');

        if (! $userResponse->successful()) {
            Log::error('Failed to fetch GitHub user data', [
                'app_id' => $appId,
                'status' => $userResponse->status(),
                'response' => $userResponse->body(),
            ]);
        }

        $userData = $userResponse->json() ?? [];

        if (empty($userData['id'])) {
            throw new Exception('AuthorizeApp.handle: GitHub user ID missing from /user response');
        }

        // Calculate token expiration
        $expiresAt = null;
        if (isset($tokenData['expires_in'])) {
            $expiresAt = now()->addSeconds((int) $tokenData['expires_in']);
        }

        // Create or update the GithubTarget record for this OAuth authorisation.
        // id = GitHub numeric ID of the authorised user/org (non-auto-increment PK),
        // which matches the X-Github-Hook-Installation-Target-Id webhook header.
        $previous = GithubTarget::where('id', (int) $userData['id'])->where('app_id', $app->id)->first();
        $connectedIn = [
            'tenant_type' => $registration['tenant_type'] ?? null,
            'tenant_id' => $registration['tenant_id'] ?? null,
        ];

        $target = GithubTarget::updateOrCreate(
            [
                'id' => (int) $userData['id'],
                'app_id' => $app->id,
            ],
            [
                'owner_id' => $user->getAuthIdentifier(),
                ...$connectedIn,
                'github_target_type' => strtolower($userData['type'] ?? 'user'),
                'github_target_login' => $userData['login'] ?? null,
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'] ?? null,
                'token_expires_at' => $expiresAt,
                'metadata' => $metadata ?: null,
            ]
        );

        // Connecting again from another tenant moves the account there, with the organisations it brought.
        if ($previous && $previous->owner_id === $target->owner_id) {
            GithubTarget::where('app_id', $app->id)
                ->where('owner_id', $target->owner_id)
                ->where('github_target_type', 'organization')
                ->where('tenant_type', $previous->tenant_type)
                ->where('tenant_id', $previous->tenant_id)
                ->update($connectedIn);
        }

        // The model refreshes installations on creation only; reconnecting must do it too.
        if (! $target->wasRecentlyCreated) {
            GithubTargetUpdatedEvent::dispatch($target);
        }
    }
}
