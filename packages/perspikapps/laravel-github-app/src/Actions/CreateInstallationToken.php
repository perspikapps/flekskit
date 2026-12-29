<?php

/**
 * CreateInstallationToken Action
 *
 * @description Mints a short-lived GitHub App installation access token via a
 *              JWT-authenticated request to the GitHub API.
 *
 *              Tokens are cached until five minutes before they expire, keyed by
 *              installation and requested repository scope, so repeated callers
 *              (queue jobs, API clients) do not hit the token endpoint each time.
 *              The token is encrypted in the cache, which may itself be a database table.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Concerns\BuildsGithubJwt;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;

class CreateInstallationToken
{
    use BuildsGithubJwt;

    /**
     * Get an installation access token, optionally scoped to repositories.
     *
     * @param  GithubAppInstallation  $installation  The installation to authenticate as.
     * @param  array<int, string>  $repositories  Repository names (without owner) to scope the token to; empty for all.
     * @return string Installation access token.
     *
     * @throws \RuntimeException When the app or its private key is missing, or the API call fails.
     */
    public function handle(GithubAppInstallation $installation, array $repositories = []): string
    {
        $repositories = array_values(array_unique($repositories));
        sort($repositories);

        $cacheKey = 'github-app:installation-token:'.$installation->id.':'.sha1(implode(',', $repositories));

        if ($cached = Cache::get($cacheKey)) {
            return Crypt::decryptString($cached);
        }

        $app = $installation->target?->app;
        $privateKey = $app?->getPrivateKeyDecrypted();

        if (! $app || ! $privateKey) {
            throw new \RuntimeException("GitHub API: no app private key configured for installation {$installation->id}");
        }

        $response = Http::withToken($this->buildJwt((int) $app->id, $privateKey), 'Bearer')
            ->withHeaders(['Accept' => 'application/vnd.github+json'])
            ->timeout(10)
            ->post(
                "https://api.github.com/app/installations/{$installation->id}/access_tokens",
                $repositories ? ['repositories' => $repositories] : (object) []
            );

        if (! $response->successful()) {
            throw new \RuntimeException(
                "GitHub API: failed to get installation token (HTTP {$response->status()})"
            );
        }

        $token = $response->json('token');

        if (! $token) {
            throw new \RuntimeException('GitHub API: installation token missing from response');
        }

        $expiresAt = $response->json('expires_at')
            ? Carbon::parse($response->json('expires_at'))->subMinutes(5)
            : now()->addMinutes(50);

        if ($expiresAt->isFuture()) {
            Cache::put($cacheKey, Crypt::encryptString($token), $expiresAt);
        }

        return $token;
    }
}
