<?php

namespace Perspikapps\LaravelFlyio;

use Perspikapps\LaravelFlyio\Builds\BuildKitBuilder;
use Perspikapps\LaravelFlyio\Client\FlyClient;
use Perspikapps\LaravelFlyio\Client\FlyCredentials;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Entry point behind the `Flyio` facade.
 */
class Flyio
{
    public function forAccount(FlyAccount $account): FlyClient
    {
        return $account->client();
    }

    public function client(string $token, string $org = 'personal'): FlyClient
    {
        return new FlyClient(new FlyCredentials($token, $org));
    }

    public function builder(FlyAccount $account, string $app): BuildKitBuilder
    {
        return new BuildKitBuilder($account->client(), $app, $account->region);
    }
}
