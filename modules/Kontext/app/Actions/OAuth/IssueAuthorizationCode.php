<?php

namespace Modules\Kontext\Actions\OAuth;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Kontext\Enums\Visibility;
use Modules\Kontext\Exceptions\OAuthException;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\OAuthClient;
use Modules\Kontext\Models\OAuthCode;

/**
 * Issue a single-use PKCE (S256) authorization code after the user consented.
 *
 * Users may authorise access to servers of teams they belong to, and to any
 * public server.
 */
class IssueAuthorizationCode
{
    public function handle(
        OAuthClient $client,
        User $user,
        McpServer $server,
        string $redirectUri,
        string $codeChallenge,
        string $codeChallengeMethod = 'S256',
        ?string $scope = null,
    ): string {
        if ($client->isRevoked() || ! $client->allowsRedirect($redirectUri)) {
            throw new OAuthException('invalid_request', 'Unknown client or redirect URI.');
        }

        if ($codeChallengeMethod !== 'S256' || ! preg_match('/^[A-Za-z0-9_-]{43,128}$/', $codeChallenge)) {
            throw new OAuthException('invalid_request', 'A valid S256 code_challenge is required.');
        }

        if (! $server->is_active) {
            throw new OAuthException('invalid_target', 'Server is not available.');
        }

        if ($server->visibility !== Visibility::Public && ! $user->belongsToTeam($server->team)) {
            throw new OAuthException('access_denied', 'You do not have access to this server.', 403);
        }

        $code = Str::random(64);

        OAuthCode::create([
            'code_hash' => hash('sha256', $code),
            'client_id' => $client->id,
            'user_id' => $user->id,
            'server_id' => $server->id,
            'redirect_uri' => $redirectUri,
            'code_challenge' => $codeChallenge,
            'scope' => $scope,
            'expires_at' => now()->addSeconds((int) config('kontext.oauth.code_ttl', 600)),
        ]);

        return $code;
    }
}
