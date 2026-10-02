<?php

namespace Modules\Kontext\Actions\OAuth;

use Illuminate\Support\Str;
use Modules\Kontext\Models\OAuthToken;

/**
 * Mint an access / refresh token pair and return the RFC 6749 token response.
 */
class IssueOAuthTokens
{
    /**
     * @return array<string, mixed>
     */
    public function handle(int $clientId, int $userId, int $serverId, ?string $scope = null): array
    {
        $accessToken = 'kxa_'.Str::random(48);
        $refreshToken = 'kxr_'.Str::random(64);
        $ttl = (int) config('kontext.oauth.access_token_ttl', 3600);

        OAuthToken::create([
            'access_hash' => hash('sha256', $accessToken),
            'refresh_hash' => hash('sha256', $refreshToken),
            'client_id' => $clientId,
            'user_id' => $userId,
            'server_id' => $serverId,
            'scope' => $scope,
            'expires_at' => now()->addSeconds($ttl),
            'refresh_expires_at' => now()->addSeconds((int) config('kontext.oauth.refresh_token_ttl', 2_592_000)),
        ]);

        return array_filter([
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => $ttl,
            'refresh_token' => $refreshToken,
            'scope' => $scope,
        ], fn ($value) => $value !== null);
    }
}
