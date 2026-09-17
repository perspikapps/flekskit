<?php

/**
 * ListRepositoryCommits tests
 *
 * @description Author and date filters map onto GitHub's query parameters and
 *              are gated to Hobby and above.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\GitKlue\Actions\ListRepositoryCommits;
use Modules\GitKlue\Exceptions\FeatureNotAvailable;
use Modules\GitKlue\Exceptions\RepositoryLocked;
use Modules\GitKlue\Models\Entitlement;
use Modules\GitKlue\Models\Repo;
use Modules\GitKlue\Tests\TestSupport;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->user = TestSupport::connectedUser();
    Repo::factory()->for($this->user)->free()->create(['owner' => 'octocat', 'name' => 'hello-world']);

    Http::fake([
        '*/commits*' => Http::response([
            TestSupport::commitListEntry('c2', ['c1'], "Add graph\n\nDetails here"),
            TestSupport::commitListEntry('c1', []),
        ], 200, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);
});

it('normalises commits for the graph', function () {
    $commits = app(ListRepositoryCommits::class)->handle($this->user, 'octocat', 'hello-world');

    expect($commits)->toHaveCount(2)
        ->and($commits->first()['sha'])->toBe('c2')
        ->and($commits->first()['short_sha'])->toBe('c2')
        ->and($commits->first()['parents'])->toBe(['c1'])
        ->and($commits->first()['subject'])->toBe('Add graph')
        ->and($commits->first()['author_login'])->toBe('octocat');
});

it('refuses author and date filters on the free tier', function () {
    expect(fn () => app(ListRepositoryCommits::class)->handle($this->user, 'octocat', 'hello-world', ['author' => 'octocat']))
        ->toThrow(FeatureNotAvailable::class);
});

it('passes author and date filters to GitHub on hobby', function () {
    Entitlement::factory()->for($this->user)->hobby()->create();

    app(ListRepositoryCommits::class)->handle($this->user, 'octocat', 'hello-world', [
        'author' => 'octocat',
        'since' => '2026-01-01',
        'until' => '2026-02-01',
        'branch' => 'main',
    ]);

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'author=octocat')
            && str_contains($request->url(), 'since=2026-01-01')
            && str_contains($request->url(), 'until=2026-02-01')
            && str_contains($request->url(), 'sha=main');
    });
});

it('allows a branch selection without a paid tier', function () {
    app(ListRepositoryCommits::class)->handle($this->user, 'octocat', 'hello-world', ['branch' => 'main']);

    Http::assertSent(fn ($request) => str_contains($request->url(), 'sha=main'));
});

it('refuses a locked repository before calling GitHub', function () {
    Repo::factory()->for($this->user)->create(['owner' => 'octocat', 'name' => 'locked']);

    expect(fn () => app(ListRepositoryCommits::class)->handle($this->user, 'octocat', 'locked'))
        ->toThrow(RepositoryLocked::class);
});
