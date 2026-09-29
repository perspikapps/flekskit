<?php

namespace Perspikapps\LaravelFlyio\Client\Concerns;

use Perspikapps\LaravelFlyio\Client\FlyClient;

/**
 * @mixin FlyClient
 */
trait ManagesApps
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listApps(): array
    {
        return (array) ($this->expect($this->machines()->get('/apps', ['org_slug' => $this->org()]), 'list apps')->json('apps') ?? []);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getApp(string $app): ?array
    {
        $response = $this->expect($this->machines()->get("/apps/{$app}"), 'get app', [404]);

        return $response->status() === 404 ? null : $response->json();
    }

    public function appExists(string $app): bool
    {
        return $this->machines()->get("/apps/{$app}")->successful();
    }

    /**
     * @param  string|null  $network  Custom private network name (apps on it can use Flycast)
     */
    public function createApp(string $app, ?string $network = null): void
    {
        $this->expect($this->machines()->post('/apps', array_filter([
            'app_name' => $app,
            'org_slug' => $this->org(),
            'network' => $network,
        ])), 'create app');
    }

    public function deleteApp(string $app): void
    {
        $this->expect($this->machines()->delete("/apps/{$app}"), 'delete app', [404]);
    }
}
