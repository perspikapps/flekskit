<?php

namespace Perspikapps\LaravelFlyio\Client;

use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * What the client needs to talk to one Fly organisation.
 */
final class FlyCredentials
{
    public function __construct(
        public readonly string $token,
        public readonly string $org = 'personal',
        public readonly ?string $endpoint = null,
    ) {
        if (trim($token) === '') {
            throw new FlyException('A Fly.io API token is required.');
        }
    }

    public static function fromAccount(FlyAccount $account): self
    {
        return new self((string) $account->api_token, $account->org_slug ?: 'personal');
    }

    /**
     * Macaroon tokens (`FlyV1 …`) carry their own scheme; classic tokens use Bearer.
     */
    public function authorizationHeader(): string
    {
        $token = trim($this->token);

        return str_starts_with($token, 'FlyV1 ') ? $token : "Bearer {$token}";
    }
}
