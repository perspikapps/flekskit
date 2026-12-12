<?php

/**
 * MintInstallationToken Action
 *
 * @description Mints a short-lived installation token of the Klicksplit GitHub App,
 *              limited to the given repositories of one owner.
 */

namespace Modules\Klicksplit\Actions;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Concerns\BuildsGithubJwt;
use RuntimeException;

class MintInstallationToken
{
    use BuildsGithubJwt;

    /**
     * @param  list<string>  $repositories  Repository names under $owner; empty means all the installation's repositories.
     * @return array{token: string, expires_at: string, slug: string}
     *
     * @throws RuntimeException
     */
    public function handle(string $owner, array $repositories = []): array
    {
        $key = (string) config('klicksplit.private_key');
        if (! str_contains($key, 'BEGIN')) {
            $key = (string) base64_decode($key);
        }
        if (! config('klicksplit.app_id') || $key === '') {
            throw new RuntimeException('Klicksplit GitHub App is not configured');
        }

        $api = fn (): PendingRequest => Http::baseUrl(config('klicksplit.github_api'))
            ->withToken($this->buildJwt((int) config('klicksplit.app_id'), $key))
            ->acceptJson()
            ->timeout(15);

        $slug = $api()->get('/app')->throw()->json('slug');
        $installation = $api()->get('/users/'.$owner.'/installation')->throw()->json('id');

        $response = $api()->post('/app/installations/'.$installation.'/access_tokens', array_filter([
            'repositories' => $repositories,
        ]))->throw();

        return [
            'token' => $response->json('token'),
            'expires_at' => $response->json('expires_at'),
            'slug' => $slug,
        ];
    }
}
