<?php

namespace Modules\Kontext\Actions\OAuth;

use Modules\Kontext\Models\OAuthClient;
use Modules\Kontext\Models\OAuthToken;

/**
 * RFC 7009 revocation: accepts an access or refresh token; unknown tokens are ignored.
 */
class RevokeOAuthToken
{
    public function handle(OAuthClient $client, string $token): bool
    {
        $hash = hash('sha256', $token);

        return OAuthToken::where('client_id', $client->id)
            ->whereNull('revoked_at')
            ->where(fn ($query) => $query->where('access_hash', $hash)->orWhere('refresh_hash', $hash))
            ->update(['revoked_at' => now()]) > 0;
    }
}
