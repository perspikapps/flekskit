<?php

namespace Modules\Kontext\Actions\Runtime;

use Illuminate\Support\Facades\Http;
use Modules\Kontext\Exceptions\DeploymentException;
use Perspikapps\LaravelGithubApp\Concerns\BuildsGithubJwt;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * Mint a short-lived GitHub App installation token able to read a repository.
 */
class MintGithubInstallationToken
{
    use BuildsGithubJwt;

    public function handle(GithubRepository $repository): string
    {
        $installation = $repository->installation;
        $app = $installation?->target?->app;
        $privateKey = $app?->getPrivateKeyDecrypted();

        if (! $installation || ! $app || ! $privateKey) {
            throw new DeploymentException("Repository {$repository->full_name} is not reachable through a configured GitHub App.");
        }

        $response = Http::withToken($this->buildJwt((int) $app->id, $privateKey))
            ->withHeaders(['Accept' => 'application/vnd.github+json'])
            ->timeout(15)
            ->post("https://api.github.com/app/installations/{$installation->id}/access_tokens", [
                'repositories' => [$repository->name],
                'permissions' => ['contents' => 'read'],
            ]);

        return (string) ($response->json('token') ?: throw new DeploymentException("GitHub refused an installation token (HTTP {$response->status()})."));
    }
}
