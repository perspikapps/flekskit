<?php

namespace Modules\Kontext\Actions\OAuth;

use Modules\Kontext\Exceptions\OAuthException;
use Modules\Kontext\Models\OAuthClient;

/**
 * Resolve the client of a token / revocation request. Confidential clients
 * must present their secret; public clients rely on PKCE.
 */
class AuthenticateOAuthClient
{
    public function handle(?string $clientId, ?string $clientSecret): OAuthClient
    {
        $client = $clientId ? OAuthClient::where('client_id', $clientId)->first() : null;

        if (! $client || $client->isRevoked()) {
            throw new OAuthException('invalid_client', 'Unknown client.', 401);
        }

        if ($client->secret_hash !== null
            && ! hash_equals($client->secret_hash, hash('sha256', (string) $clientSecret))) {
            throw new OAuthException('invalid_client', 'Client authentication failed.', 401);
        }

        return $client;
    }
}
