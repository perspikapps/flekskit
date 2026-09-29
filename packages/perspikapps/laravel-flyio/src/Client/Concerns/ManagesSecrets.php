<?php

namespace Perspikapps\LaravelFlyio\Client\Concerns;

use Perspikapps\LaravelFlyio\Client\FlyClient;

/**
 * App secrets are write-only: only their names can be read back. They are
 * injected as env vars into machines when they boot.
 *
 * @mixin FlyClient
 */
trait ManagesSecrets
{
    /**
     * @return array<int, array{name: string, createdAt: string|null}>
     */
    public function listSecretsDetailed(string $app): array
    {
        $data = $this->graphql('query($appName: String!) { app(name: $appName) { secrets { name createdAt } } }', ['appName' => $app], 'list secrets');

        return array_values(array_map(fn (array $secret) => [
            'name' => (string) $secret['name'],
            'createdAt' => $secret['createdAt'] ?? null,
        ], (array) ($data['app']['secrets'] ?? [])));
    }

    /**
     * @return array<int, string>
     */
    public function listSecrets(string $app): array
    {
        return array_column($this->listSecretsDetailed($app), 'name');
    }

    /**
     * @param  array<string, string>  $secrets
     */
    public function setSecrets(string $app, array $secrets): void
    {
        if ($secrets === []) {
            return;
        }

        $this->graphql(
            'mutation($input: SetSecretsInput!) { setSecrets(input: $input) { app { name } } }',
            ['input' => [
                'appId' => $app,
                'secrets' => collect($secrets)->map(fn ($value, $key) => ['key' => (string) $key, 'value' => (string) $value])->values()->all(),
                'replaceAll' => false,
            ]],
            'set secrets',
        );
    }

    /**
     * @param  array<int, string>  $keys
     */
    public function unsetSecrets(string $app, array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $this->graphql(
            'mutation($input: UnsetSecretsInput!) { unsetSecrets(input: $input) { app { name } } }',
            ['input' => ['appId' => $app, 'keys' => array_values($keys)]],
            'unset secrets',
        );
    }
}
