<?php

namespace Perspikapps\LaravelFlyio\Client;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelFlyio\Client\Concerns\ManagesApps;
use Perspikapps\LaravelFlyio\Client\Concerns\ManagesCertificates;
use Perspikapps\LaravelFlyio\Client\Concerns\ManagesIps;
use Perspikapps\LaravelFlyio\Client\Concerns\ManagesMachines;
use Perspikapps\LaravelFlyio\Client\Concerns\ManagesSecrets;
use Perspikapps\LaravelFlyio\Client\Concerns\ManagesVolumes;
use Perspikapps\LaravelFlyio\Client\Concerns\ReadsLogs;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;

/**
 * Fly.io API client for one organisation: the Machines REST API, plus the
 * GraphQL API (IPs, secrets, certificates) and the logs API.
 */
class FlyClient
{
    use ManagesApps;
    use ManagesCertificates;
    use ManagesIps;
    use ManagesMachines;
    use ManagesSecrets;
    use ManagesVolumes;
    use ReadsLogs;

    public const MACHINES_URL = 'https://api.machines.dev/v1';

    public const GRAPHQL_URL = 'https://api.fly.io/graphql';

    public const LOGS_URL = 'https://api.fly.io/api/v1';

    public function __construct(protected FlyCredentials $credentials) {}

    public function credentials(): FlyCredentials
    {
        return $this->credentials;
    }

    public function org(): string
    {
        return $this->credentials->org;
    }

    /**
     * Whether the token can list the organisation's apps.
     */
    public function ping(): bool
    {
        return $this->machines(10)->get('/apps', ['org_slug' => $this->org()])->successful();
    }

    /**
     * Machines REST API request.
     */
    public function machines(?int $timeout = null): PendingRequest
    {
        return $this->authorized(Http::baseUrl(rtrim($this->credentials->endpoint ?: config('flyio.api.machines', self::MACHINES_URL), '/')))
            ->acceptJson()
            ->timeout($timeout ?? (int) config('flyio.api.timeout', 30));
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function graphql(string $query, array $variables, string $operation): array
    {
        $response = $this->authorized(Http::timeout((int) config('flyio.api.timeout', 30)))
            ->post(config('flyio.api.graphql', self::GRAPHQL_URL), ['query' => $query, 'variables' => $variables]);

        if ($response->failed() || $response->json('errors')) {
            throw new FlyException("Fly {$operation} failed: ".($response->json('errors.0.message') ?? 'HTTP '.$response->status()), $response->status());
        }

        return (array) $response->json('data');
    }

    protected function authorized(PendingRequest $request): PendingRequest
    {
        return $request->withHeaders(['Authorization' => $this->credentials->authorizationHeader()]);
    }

    protected function expect(Response $response, string $operation, array $tolerated = []): Response
    {
        if ($response->failed() && ! in_array($response->status(), $tolerated, true)) {
            throw new FlyException(sprintf(
                'Fly %s failed (HTTP %d): %s',
                $operation,
                $response->status(),
                $response->json('error') ?? substr($response->body(), 0, 500),
            ), $response->status());
        }

        return $response;
    }
}
