<?php

/**
 * GetAuthorizationUrl Action
 *
 * @description Action to generate the GitHub App authorization URL, using a registration token as state.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Exception;
use Illuminate\Support\Facades\Session;
use Perspikapps\LaravelGithubApp\GithubApp as GithubAppManager;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

class GetAuthorizationUrl
{
    /**
     * Generate the authorization URL for a given GitHub App ID.
     * Uses the state parameter to carry a registration token for callback identification.
     *
     * @param  string|null  $state  Registration token or state
     *
     * @throws Exception
     */
    public function handle(int $appId, ?string $state = null, ?array $scopes = null, ?string $redirectUrl = null): string
    {
        $app = GithubApp::where('id', $appId)
            ->first();
        if (! $app) {
            throw new Exception('GetAuthorizationUrl.handle: GitHub App not found');
        }
        // If no state provided, generate a registration token (UUID)
        $registrationToken = $state ?? bin2hex(random_bytes(16));
        // The connection will belong to the tenant the user is working in now, whatever they open meanwhile
        $tenant = GithubAppManager::tenantModel()
            ? auth()->user()?->{config('github-app.current_tenant_relation', 'currentTeam')}
            : null;
        // Store the token in session for later lookup on callback
        Session::put("github_app_registration_token:{$registrationToken}", [
            'app_id' => $appId,
            'tenant_type' => $tenant?->getMorphClass(),
            'tenant_id' => $tenant?->getKey(),
            'created_at' => now(),
        ]);
        $params = [
            'client_id' => $app->client_id,
            'state' => $registrationToken,
        ];
        $params['redirect_uri'] = $redirectUrl ?: route('github-app.callback');
        if ($scopes) {
            $params['scope'] = implode(' ', $scopes);
        } elseif (! empty(config('github-app.oauth.scopes'))) {
            $params['scope'] = implode(' ', config('github-app.oauth.scopes'));
        }

        return config('github-app.oauth.authorize_url').'?'.http_build_query($params);
    }
}
