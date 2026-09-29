<?php

namespace Perspikapps\LaravelFlyio\Client\Concerns;

use Perspikapps\LaravelFlyio\Client\FlyClient;

/**
 * @mixin FlyClient
 */
trait ManagesIps
{
    public const IP_TYPES = ['shared_v4', 'v4', 'v6', 'private_v6'];

    /**
     * @return array<int, array{id: string, address: string, type: string, region: string|null, createdAt: string|null}>
     */
    public function listIps(string $app): array
    {
        $data = $this->graphql(
            'query($appName: String!) { app(name: $appName) { ipAddresses { nodes { id address type region createdAt } } sharedIpAddress } }',
            ['appName' => $app],
            'list IP addresses',
        );

        $ips = array_map(fn (array $ip) => [
            'id' => (string) $ip['id'],
            'address' => (string) $ip['address'],
            'type' => strtolower((string) $ip['type']),
            'region' => $ip['region'] ?? null,
            'createdAt' => $ip['createdAt'] ?? null,
        ], (array) ($data['app']['ipAddresses']['nodes'] ?? []));

        if (! empty($data['app']['sharedIpAddress'])) {
            $ips[] = ['id' => 'shared', 'address' => (string) $data['app']['sharedIpAddress'], 'type' => 'shared_v4', 'region' => null, 'createdAt' => null];
        }

        return array_values($ips);
    }

    /**
     * Give the app an address: a shared IPv4 for public apps, a Flycast
     * private IPv6 for private-network apps, or dedicated v4 / v6.
     */
    public function allocateIp(string $app, string $type, ?string $region = null): void
    {
        $this->graphql(
            'mutation($input: AllocateIPAddressInput!) { allocateIpAddress(input: $input) { ipAddress { address } } }',
            ['input' => array_filter(['appId' => $app, 'type' => $type, 'region' => $region])],
            'IP allocation',
        );
    }

    public function releaseIp(string $app, string $address): void
    {
        $this->graphql(
            'mutation($input: ReleaseIPAddressInput!) { releaseIpAddress(input: $input) { app { name } } }',
            ['input' => ['appId' => $app, 'ip' => $address]],
            'IP release',
        );
    }
}
