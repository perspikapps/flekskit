<?php

/**
 * TestSupport
 *
 * @description Shared fixtures for the GitKlue test suite: a user with a GitHub
 *              OAuth connection, and the GitHub API payload shapes the Actions
 *              parse.
 */

namespace Modules\GitKlue\Tests;

use App\Models\User;
use Illuminate\Support\Facades\Event;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class TestSupport
{
    /**
     * Create a user that has authorised the GitHub App.
     *
     * Creating a GithubTarget fires GithubTargetUpdatedEvent, whose listener
     * would reach for the real GitHub API to refresh installations. GitKlue does
     * not care about installations, so the event is faked for this one call
     * rather than for the whole test.
     */
    public static function connectedUser(?User $user = null, string $token = 'gho_test_token'): User
    {
        $user ??= User::factory()->create();

        $app = GithubApp::firstOrCreate(
            ['id' => 424242],
            ['name' => 'GitKlue Test App', 'slug' => 'gitklue-test-app', 'client_id' => 'Iv1.test']
        );

        Event::fakeFor(function () use ($user, $app, $token) {
            GithubTarget::updateOrCreate(
                ['id' => 1000 + (int) $user->getKey(), 'app_id' => $app->id],
                [
                    'owner_id' => $user->getKey(),
                    'github_target_type' => 'user',
                    'github_target_login' => 'octocat',
                    'access_token' => $token,
                ]
            );
        });

        return $user;
    }

    /**
     * A GitHub commit list entry, as `GET /repos/{owner}/{repo}/commits` returns it.
     *
     * @param  array<int, string>  $parents
     * @return array<string, mixed>
     */
    public static function commitListEntry(string $sha, array $parents = [], string $message = 'Commit message'): array
    {
        return [
            'sha' => $sha,
            'parents' => array_map(fn (string $parent) => ['sha' => $parent], $parents),
            'commit' => [
                'message' => $message,
                'author' => ['name' => 'Octo Cat', 'email' => 'octo@example.com', 'date' => '2026-01-01T12:00:00Z'],
            ],
            'author' => ['login' => 'octocat', 'avatar_url' => 'https://example.test/avatar.png'],
        ];
    }

    /**
     * Headers GitHub attaches to a successful, non-exhausted response.
     *
     * @return array<string, string>
     */
    public static function rateLimitHeaders(int $remaining = 4999): array
    {
        return [
            'x-ratelimit-limit' => '5000',
            'x-ratelimit-remaining' => (string) $remaining,
            'x-ratelimit-reset' => (string) (time() + 3600),
        ];
    }
}
