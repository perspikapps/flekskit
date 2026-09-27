<?php

namespace Modules\KlickSplit\Actions;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Actions\CreateInstallationToken;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use RuntimeException;

/**
 * OpenPullRequest Action
 *
 * Opens a pull request on a repository, or updates the open one already
 * using the same head branch, so repeated syncs keep a single PR.
 */
class OpenPullRequest
{
    /**
     * @param  GithubRepository  $repository  Repository to open the PR on.
     * @param  string  $head  Head branch name (in the same repository).
     * @param  string  $base  Base branch name.
     * @param  string  $title  Pull request title.
     * @param  string  $body  Pull request body (markdown).
     * @return string The pull request HTML URL.
     *
     * @throws RuntimeException When the GitHub API rejects the request.
     */
    public function handle(GithubRepository $repository, string $head, string $base, string $title, string $body): string
    {
        $client = $this->client($repository);
        $owner = explode('/', $repository->full_name)[0];

        $existing = $client->get("repos/{$repository->full_name}/pulls", [
            'head' => "{$owner}:{$head}",
            'base' => $base,
            'state' => 'open',
        ])->json('0.number');

        $response = $existing
            ? $client->patch("repos/{$repository->full_name}/pulls/{$existing}", ['title' => $title, 'body' => $body])
            : $client->post("repos/{$repository->full_name}/pulls", [
                'head' => $head,
                'base' => $base,
                'title' => $title,
                'body' => $body,
            ]);

        if (! $response->successful() || ! $response->json('html_url')) {
            throw new RuntimeException("GitHub API: could not open pull request on {$repository->full_name} (HTTP {$response->status()})");
        }

        return $response->json('html_url');
    }

    protected function client(GithubRepository $repository): PendingRequest
    {
        return Http::baseUrl('https://api.github.com/')
            ->withToken(app(CreateInstallationToken::class)->handle($repository->installation, [$repository->name]))
            ->withHeaders(['Accept' => 'application/vnd.github+json'])
            ->timeout(15);
    }
}
