<?php

/**
 * Handle the GitHub OAuth registration and token exchange for a user.
 *
 * @description Exchanges the OAuth code for a GitHub user access token and stores it for the user.
 *
 * @method static handle(array $params): bool
 */

namespace Modules\SynoPkgHub\Actions;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Models\SynoPkgHubAppInstallation;
use Modules\SynoPkgHub\Models\User;

class RegisterApp
{
    /**
     * Handle the registration and token exchange.
     *
     * @param  array  $params  ['user' => SynoPkgHubUser, 'code' => string, 'state' => string, 'client_id' => string, 'client_secret' => string, 'redirect_uri' => string]
     */
    public static function handle(array $params): bool
    {
        $user = $params['user'];
        $code = $params['code'];
        $clientId = $params['client_id'];
        $clientSecret = $params['client_secret'];
        $redirectUri = $params['redirect_uri'];

        $response = Http::asForm()->post('https://github.com/login/oauth/access_token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ]);

        dump($response->body());

        parse_str($response->body(), $data);
        if (! isset($data['access_token'])) {
            Log::error('GitHub OAuth failed', ['response' => $response->body()]);

            return false;
        }
        SynoPkgHubAppInstallation::updateOrCreate(
            ['user_id' => $user->id],
            [
                'github_access_token' => $data['access_token'],
                'github_refresh_token' => $data['refresh_token'] ?? null,
                'token_expires_in' => $data['expires_in'] ?? null,
                'refresh_token_expires_in' => $data['refresh_token_expires_in'] ?? null,
                'status' => 'registered',
                'registered_at' => now(),
                'uninstalled_at' => null,
            ]
        );

        return true;
    }
}
