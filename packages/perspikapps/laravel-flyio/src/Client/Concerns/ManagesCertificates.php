<?php

namespace Perspikapps\LaravelFlyio\Client\Concerns;

use Perspikapps\LaravelFlyio\Client\FlyClient;

/**
 * @mixin FlyClient
 */
trait ManagesCertificates
{
    /**
     * Custom-domain TLS certificates of an app.
     *
     * @return array<int, array{hostname: string, clientStatus: string|null, createdAt: string|null}>
     */
    public function listCertificates(string $app): array
    {
        $data = $this->graphql(
            'query($appName: String!) { app(name: $appName) { certificates { nodes { hostname clientStatus createdAt } } } }',
            ['appName' => $app],
            'list certificates',
        );

        return array_values(array_map(fn (array $certificate) => [
            'hostname' => (string) $certificate['hostname'],
            'clientStatus' => $certificate['clientStatus'] ?? null,
            'createdAt' => $certificate['createdAt'] ?? null,
        ], (array) ($data['app']['certificates']['nodes'] ?? [])));
    }
}
