<?php

namespace Modules\Kontext\Actions\OAuth;

use Illuminate\Support\Facades\DB;
use Modules\Kontext\Exceptions\OAuthException;
use Modules\Kontext\Models\OAuthClient;
use Modules\Kontext\Models\OAuthCode;
use Modules\Kontext\Models\OAuthToken;

/**
 * `authorization_code` grant: verify the code, redirect URI, PKCE verifier and
 * optional resource indicator, then issue tokens. Replaying a code revokes
 * every token it produced (OAuth 2.1 §4.1.3).
 */
class ExchangeAuthorizationCode
{
    /**
     * @return array<string, mixed>
     */
    public function handle(OAuthClient $client, string $code, string $codeVerifier, string $redirectUri, ?string $resource = null): array
    {
        $replayed = null;

        $tokens = DB::transaction(function () use ($client, $code, $codeVerifier, $redirectUri, $resource, &$replayed) {
            $authCode = OAuthCode::where('code_hash', hash('sha256', $code))->lockForUpdate()->first();

            if (! $authCode || $authCode->client_id !== $client->id) {
                throw new OAuthException('invalid_grant', 'Invalid authorization code.');
            }

            if ($authCode->used_at !== null) {
                $replayed = $authCode;

                return null;
            }

            if ($authCode->expires_at->isPast()) {
                throw new OAuthException('invalid_grant', 'Authorization code expired.');
            }

            if (! hash_equals($authCode->redirect_uri, $redirectUri)) {
                throw new OAuthException('invalid_grant', 'redirect_uri mismatch.');
            }

            $challenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

            if (! hash_equals($authCode->code_challenge, $challenge)) {
                throw new OAuthException('invalid_grant', 'PKCE verification failed.');
            }

            if ($resource !== null && rtrim($resource, '/') !== rtrim($authCode->server->endpointUrl(), '/')) {
                throw new OAuthException('invalid_target', 'Resource does not match the authorised server.');
            }

            $authCode->forceFill(['used_at' => now()])->save();

            return (new IssueOAuthTokens)->handle($client->id, $authCode->user_id, $authCode->server_id, $authCode->scope);
        });

        if ($replayed !== null) {
            // Revoke outside the transaction so the revocation is not rolled back by the error.
            OAuthToken::where('client_id', $client->id)
                ->where('user_id', $replayed->user_id)
                ->where('server_id', $replayed->server_id)
                ->where('created_at', '>=', $replayed->used_at)
                ->update(['revoked_at' => now()]);

            throw new OAuthException('invalid_grant', 'Authorization code already used.');
        }

        return $tokens;
    }
}
