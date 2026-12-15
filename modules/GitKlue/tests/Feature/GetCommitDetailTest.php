<?php

/**
 * GetCommitDetail tests
 *
 * @description Covers the changed-file normalisation and the two GitHub
 *              destinations the file action sheet offers.
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\GitKlue\Actions\GetCommitDetail;
use Modules\GitKlue\Exceptions\RepositoryLocked;
use Modules\GitKlue\Models\Repo;
use Modules\GitKlue\Tests\TestSupport;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->user = TestSupport::connectedUser();
    Repo::factory()->for($this->user)->free()->create(['owner' => 'octocat', 'name' => 'hello-world']);

    Http::fake([
        '*/commits/abc1234*' => Http::response([
            'sha' => 'abc1234',
            'html_url' => 'https://github.com/octocat/hello-world/commit/abc1234',
            'commit' => [
                'message' => "Add the graph\n\nWhy it changed",
                'author' => ['name' => 'Octo Cat', 'email' => 'octo@example.com', 'date' => '2026-01-01T12:00:00Z'],
            ],
            'author' => ['login' => 'octocat', 'avatar_url' => 'https://example.test/a.png'],
            'parents' => [['sha' => 'c1']],
            'stats' => ['additions' => 10, 'deletions' => 2, 'total' => 12],
            'files' => [
                ['filename' => 'src/Graph/Layout.php', 'status' => 'modified', 'additions' => 10,
                    'deletions' => 2, 'changes' => 12,
                    'blob_url' => 'https://github.com/octocat/hello-world/blob/abc1234/src/Graph/Layout.php'],
                ['filename' => 'README.md', 'status' => 'added', 'additions' => 3, 'deletions' => 0, 'changes' => 3],
            ],
        ], 200, TestSupport::rateLimitHeaders()),
        '*' => Http::response([], 200),
    ]);
});

it('splits the commit message into subject and body', function () {
    $commit = app(GetCommitDetail::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234');

    expect($commit['subject'])->toBe('Add the graph')
        ->and($commit['body'])->toBe('Why it changed')
        ->and($commit['short_sha'])->toBe('abc1234');
});

it('reports the commit stats and author', function () {
    $commit = app(GetCommitDetail::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234');

    expect($commit['stats']['additions'])->toBe(10)
        ->and($commit['stats']['deletions'])->toBe(2)
        ->and($commit['author_login'])->toBe('octocat')
        ->and($commit['parents'])->toBe(['c1']);
});

it('keeps the blob url GitHub supplies for a file', function () {
    $commit = app(GetCommitDetail::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234');

    expect($commit['files'][0]['file_url'])
        ->toBe('https://github.com/octocat/hello-world/blob/abc1234/src/Graph/Layout.php');
});

it('builds a blob url when GitHub omits one', function () {
    $commit = app(GetCommitDetail::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234');

    expect($commit['files'][1]['file_url'])
        ->toBe('https://github.com/octocat/hello-world/blob/abc1234/README.md');
});

it('anchors the diff url at the file', function () {
    $commit = app(GetCommitDetail::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234');

    expect($commit['files'][0]['diff_url'])->toBe(
        'https://github.com/octocat/hello-world/commit/abc1234#diff-'.hash('sha256', 'src/Graph/Layout.php')
    );
});

it('splits a file path for the mobile list', function () {
    $commit = app(GetCommitDetail::class)->handle($this->user, 'octocat', 'hello-world', 'abc1234');

    expect($commit['files'][0]['basename'])->toBe('Layout.php')
        ->and($commit['files'][0]['directory'])->toBe('src/Graph')
        ->and($commit['files'][1]['directory'])->toBe('');
});

it('refuses a locked repository', function () {
    Repo::factory()->for($this->user)->create(['owner' => 'octocat', 'name' => 'locked']);

    expect(fn () => app(GetCommitDetail::class)->handle($this->user, 'octocat', 'locked', 'abc1234'))
        ->toThrow(RepositoryLocked::class);
});
