<?php

namespace Perspikapps\LaravelFlyio\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Perspikapps\LaravelFlyio\Client\FlyClient forAccount(\Perspikapps\LaravelFlyio\Models\FlyAccount $account)
 * @method static \Perspikapps\LaravelFlyio\Client\FlyClient client(string $token, string $org = 'personal')
 * @method static \Perspikapps\LaravelFlyio\Builds\BuildKitBuilder builder(\Perspikapps\LaravelFlyio\Models\FlyAccount $account, string $app)
 *
 * @see \Perspikapps\LaravelFlyio\Flyio
 */
class Flyio extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'flyio';
    }
}
