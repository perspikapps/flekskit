<?php

/**
 * ListCommitComments tests
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\GitKlue\Actions\ListCommitComments;
use Modules\GitKlue\Models\Repo;
use Modules\GitKlue\Tests\TestSupport;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->user = TestSupport::connectedUser();
    Repo::factory()->for($this->user)->free()->create(['owner' => 'octocat', 'name' => 'hello-world']);
});

it('returns the commit comments', function () {
    Http::fake([
        '*/commits/abc1234/comments*' => Http::response([
            ['id' => 1, 'body' => 'Nice one', 'user' => ['login' => 'octocat'], 'created_at' => '2026-01-02T00:00:00Z'],
        ], 200, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);

    $comments = app(ListCommitComments::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234');

    expect($comments)->toHaveCount(1)
        ->and($comments->first()['source'])->toBe('commit')
        ->and($comments->first()['author_login'])->toBe('octocat');
});

it('merges pull request review comments pointing at the same commit', function () {
    Http::fake([
        '*/commits/abc1234/comments*' => Http::response([
            ['id' => 1, 'body' => 'Commit comment', 'user' => ['login' => 'octocat'], 'created_at' => '2026-01-03T00:00:00Z'],
        ], 200, TestSupport::rateLimitHeaders()),
        '*/pulls/7/comments*' => Http::response([
            ['id' => 2, 'body' => 'Review comment', 'user' => ['login' => 'hubot'], 'commit_id' => 'abc1234',
                'path' => 'src/A.php', 'line' => 12, 'created_at' => '2026-01-02T00:00:00Z'],
            ['id' => 3, 'body' => 'Other commit', 'user' => ['login' => 'hubot'], 'commit_id' => 'zzz',
                'created_at' => '2026-01-01T00:00:00Z'],
        ], 200, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);

    $comments = app(ListCommitComments::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234', 7);

    expect($comments)->toHaveCount(2)
        // Sorted oldest first: the review comment predates the commit comment.
        ->and($comments->first()['source'])->toBe('review')
        ->and($comments->first()['path'])->toBe('src/A.php')
        ->and($comments->last()['source'])->toBe('commit');
});

it('still renders commit comments when the pull request is unreadable', function () {
    Http::fake([
        '*/commits/abc1234/comments*' => Http::response([
            ['id' => 1, 'body' => 'Commit comment', 'user' => ['login' => 'octocat'], 'created_at' => '2026-01-03T00:00:00Z'],
        ], 200, TestSupport::rateLimitHeaders()),
        '*/pulls/7/comments*' => Http::response(['message' => 'Not Found'], 404, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);

    expect(app(ListCommitComments::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234', 7))
        ->toHaveCount(1);
});
