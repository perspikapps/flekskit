<?php

namespace Perspikapps\LaravelFlyio\Support;

use Perspikapps\LaravelFlyio\Client\FlyClient;

/**
 * An app's repository in the Fly registry, with push credentials (`x` + the
 * organisation token).
 */
final class FlyRegistry
{
    public function __construct(
        public readonly string $repository,
        public readonly string $username,
        public readonly string $password,
    ) {}

    public static function forApp(FlyClient $client, string $app): self
    {
        return new self(config('flyio.api.registry', 'registry.fly.io').'/'.$app, 'x', $client->credentials()->token);
    }

    public function serverAddress(): string
    {
        return explode('/', $this->repository, 2)[0];
    }

    public function tag(string $tag): string
    {
        return "{$this->repository}:{$tag}";
    }

    /**
     * Docker `config.json` authenticating against the registry.
     */
    public function dockerConfigJson(): string
    {
        return (string) json_encode(['auths' => [
            $this->serverAddress() => ['auth' => base64_encode("{$this->username}:{$this->password}")],
        ]]);
    }
}
