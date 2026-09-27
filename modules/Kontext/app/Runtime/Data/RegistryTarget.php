<?php

namespace Modules\Kontext\Runtime\Data;

/**
 * An image repository plus the credentials to push to it.
 */
final class RegistryTarget
{
    public function __construct(
        public readonly string $repository,
        public readonly ?string $username = null,
        public readonly ?string $password = null,
    ) {}

    public function serverAddress(): string
    {
        return explode('/', $this->repository, 2)[0];
    }

    /**
     * Value of Docker's X-Registry-Auth header.
     */
    public function dockerAuthHeader(): string
    {
        return rtrim(strtr(base64_encode((string) json_encode([
            'username' => (string) $this->username,
            'password' => (string) $this->password,
            'serveraddress' => $this->serverAddress(),
        ])), '+/', '-_'), '=');
    }
}
