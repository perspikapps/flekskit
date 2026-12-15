<?php

/**
 * GithubUserClient
 *
 * @description Thin transport wrapper around the GitHub REST API, authenticated
 *              with the signed-in user's OAuth token. The token is read from the
 *              `github_targets` table maintained by perspikapps/laravel-github-app,
 *              so GitKlue stores no GitHub credentials of its own.
 *
 *              This class carries no business rules - it only moves bytes and
 *              translates GitHub's rate-limit response into a domain exception.
 *              All decisions live in the module's Action classes.
 */

namespace Modules\GitKlue\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\GitKlue\Exceptions\GithubRateLimitExceeded;
use Modules\GitKlue\Exceptions\MissingGithubConnection;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use RuntimeException;

class GithubUserClient
{
    /**
     * Rate-limit headers from the most recent response.
     *
     * @var array<string, int|null>
     */
    protected array $rateLimit = [
        'limit' => null,
        'remaining' => null,
        'reset' => null,
    ];

    public function __construct(protected User $user) {}

    /**
     * Build a client for the given user.
     */
    public static function for(User $user): self
    {
        return new self($user);
    }

    /**
     * GET a GitHub API path and return the decoded body.
     *
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send('get', $path, $query);
    }

    /**
     * POST to a GitHub API path and return the decoded body.
     *
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function post(string $path, array $payload = []): array
    {
        return $this->send('post', $path, $payload);
    }

    /**
     * Rate-limit state observed on the most recent response.
     *
     * @return array{limit: int|null, remaining: int|null, reset: int|null}
     */
    public function rateLimit(): array
    {
        return $this->rateLimit;
    }

    /**
     * Whether the user has an authorised GitHub connection at all.
     */
    public function isConnected(): bool
    {
        return $this->target() !== null;
    }

    /**
     * The GitHub login the user authorised with, when connected.
     */
    public function login(): ?string
    {
        return $this->target()?->github_target_login;
    }

    /**
     * Perform the request, recording rate-limit headers and mapping failures.
     *
     * @param  array<string, mixed>  $data
     * @return array<mixed>
     */
    protected function send(string $method, string $path, array $data): array
    {
        $response = $this->request()->{$method}($this->url($path), $data);

        $this->rememberRateLimit($response);

        if ($this->isRateLimited($response)) {
            throw new GithubRateLimitExceeded(
                resetsAt: $this->rateLimit['reset'] ? CarbonImmutable::createFromTimestamp($this->rateLimit['reset']) : null,
                limit: $this->rateLimit['limit'] ?? 0,
            );
        }

        if ($response->failed()) {
            throw new RuntimeException(
                "GitKlue: GitHub request {$method} {$path} failed with status {$response->status()}."
            );
        }

        return (array) $response->json();
    }

    /**
     * A pending request carrying the user's token and GitHub's API headers.
     */
    protected function request(): PendingRequest
    {
        $target = $this->target();

        if (! $target) {
            throw MissingGithubConnection::forUser((int) $this->user->getKey());
        }

        return Http::withToken($target->access_token)
            ->withHeaders([
                'Accept' => 'application/vnd.github+json',
                'X-GitHub-Api-Version' => '2022-11-28',
            ])
            ->timeout((int) config('gitklue.github.timeout', 15))
            ->acceptJson();
    }

    /**
     * The GitHub OAuth target (user or org token) for the signed-in user.
     */
    protected function target(): ?GithubTarget
    {
        $query = GithubTarget::query()
            ->where('owner_id', $this->user->getKey())
            ->whereNotNull('access_token');

        if ($appId = config('gitklue.github.app_id')) {
            $query->where('app_id', (int) $appId);
        }

        return $query->latest('updated_at')->first();
    }

    /**
     * Expand a relative API path into an absolute URL.
     */
    protected function url(string $path): string
    {
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return rtrim((string) config('gitklue.github.api_url'), '/').'/'.ltrim($path, '/');
    }

    /**
     * Capture the rate-limit headers from a response.
     */
    protected function rememberRateLimit(Response $response): void
    {
        foreach (['limit', 'remaining', 'reset'] as $key) {
            $value = $response->header('x-ratelimit-'.$key);
            $this->rateLimit[$key] = $value === '' ? null : (int) $value;
        }
    }

    /**
     * GitHub signals exhaustion with 403/429 and a zero remaining budget.
     */
    protected function isRateLimited(Response $response): bool
    {
        if (! in_array($response->status(), [403, 429], true)) {
            return false;
        }

        return $this->rateLimit['remaining'] === 0
            || str_contains(strtolower((string) $response->json('message')), 'rate limit');
    }
}
