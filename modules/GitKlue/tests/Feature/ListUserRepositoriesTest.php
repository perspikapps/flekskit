<?php

/**
 * ListUserRepositories tests
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\GitKlue\Actions\ListUserRepositories;
use Modules\GitKlue\Exceptions\GithubRateLimitExceeded;
use Modules\GitKlue\Exceptions\MissingGithubConnection;
use Modules\GitKlue\Tests\TestSupport;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('lists the repositories GitHub returns', function () {
    $user = TestSupport::connectedUser();

    Http::fake([
        'api.github.com/user/repos*' => Http::response([
            ['id' => 1, 'name' => 'hello-world', 'full_name' => 'octocat/hello-world', 'private' => false,
                'default_branch' => 'main', 'description' => 'Test', 'pushed_at' => '2026-01-01T00:00:00Z',
                'owner' => ['login' => 'octocat']],
        ], 200, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);

    $repositories = app(ListUserRepositories::class)->handle($user);

    expect($repositories)->toHaveCount(1)
        ->and($repositories->first()['owner'])->toBe('octocat')
        ->and($repositories->first()['name'])->toBe('hello-world');
});

it('filters by the search term', function () {
    $user = TestSupport::connectedUser();

    Http::fake([
        'api.github.com/user/repos*' => Http::response([
            ['id' => 1, 'name' => 'alpha', 'full_name' => 'octocat/alpha', 'owner' => ['login' => 'octocat']],
            ['id' => 2, 'name' => 'beta', 'full_name' => 'octocat/beta', 'owner' => ['login' => 'octocat']],
        ], 200, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);

    expect(app(ListUserRepositories::class)->handle($user, 1, 'BET')->pluck('name')->all())->toBe(['beta']);
});

it('refuses to call GitHub without a connection', function () {
    Http::fake();

    expect(fn () => app(ListUserRepositories::class)->handle(User::factory()->create()))
        ->toThrow(MissingGithubConnection::class);
});

it('surfaces an exhausted rate limit', function () {
    $user = TestSupport::connectedUser();
    $resetsAt = time() + 600;

    Http::fake([
        'api.github.com/user/repos*' => Http::response(
            ['message' => 'API rate limit exceeded'],
            403,
            ['x-ratelimit-limit' => '5000', 'x-ratelimit-remaining' => '0', 'x-ratelimit-reset' => (string) $resetsAt],
        ),
        '*' => Http::response([], 200),
    ]);

    expect(fn () => app(ListUserRepositories::class)->handle($user))->toThrow(GithubRateLimitExceeded::class);
});
