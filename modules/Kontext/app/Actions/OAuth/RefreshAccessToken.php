<?php

namespace Modules\Kontext\Actions\OAuth;

use Illuminate\Support\Facades\DB;
use Modules\Kontext\Exceptions\OAuthException;
use Modules\Kontext\Models\OAuthClient;
use Modules\Kontext\Models\OAuthToken;

/**
 * `refresh_token` grant with rotation: the old pair is revoked and a new one issued.
 */
class RefreshAccessToken
{
    /**
     * @return array<string, mixed>
     */
    public function handle(OAuthClient $client, string $refreshToken): array
    {
        return DB::transaction(function () use ($client, $refreshToken) {
            $token = OAuthToken::where('refresh_hash', hash('sha256', $refreshToken))->lockForUpdate()->first();

            if (! $token
                || $token->client_id !== $client->id
                || $token->revoked_at !== null
                || $token->refresh_expires_at?->isPast()) {
                throw new OAuthException('invalid_grant', 'Invalid refresh token.');
            }

            $token->forceFill(['revoked_at' => now()])->save();

            return (new IssueOAuthTokens)->handle($client->id, $token->user_id, $token->server_id, $token->scope);
        });
    }
}
