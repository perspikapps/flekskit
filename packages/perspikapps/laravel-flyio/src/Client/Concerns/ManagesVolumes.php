<?php

namespace Perspikapps\LaravelFlyio\Client\Concerns;

use Perspikapps\LaravelFlyio\Client\FlyClient;

/**
 * @mixin FlyClient
 */
trait ManagesVolumes
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listVolumes(string $app): array
    {
        return (array) $this->expect($this->machines()->get("/apps/{$app}/volumes"), 'list volumes')->json();
    }
}
