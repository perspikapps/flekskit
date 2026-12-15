<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Jobs\RunSync;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\SyncRun;
use Modules\KlickSplit\Tests\Support\Fixtures;
use Perspikapps\LaravelGithubApp\Events\GithubPullRequestEvent;
use Perspikapps\LaravelGithubApp\Events\GithubPushEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
    $this->mapping = Fixtures::mapping();
    $this->githubApp = GithubApp::first();
});

function pushEvent(GithubApp $app, string $ref, array $files = ['packages/lib/a.php'], string $repo = 'acme/mono'): void
{
    event(new GithubPushEvent($app, null, 'push', [
        'ref' => $ref,
        'after' => str_repeat('b', 40),
        'repository' => ['full_name' => $repo],
        'commits' => [['added' => [], 'modified' => $files, 'removed' => []]],
    ]));
}

function pullRequestEvent(GithubApp $app, array $pullRequest, string $action = 'closed', string $repo = 'acme/lib'): void
{
    event(new GithubPullRequestEvent($app, null, 'pull_request', [
        'action' => $action,
        'repository' => ['full_name' => $repo],
        'pull_request' => array_replace_recursive([
            'merged' => true,
            'merge_commit_sha' => str_repeat('c', 40),
            'base' => ['ref' => 'main'],
            'head' => ['ref' => 'feature'],
        ], $pullRequest),
    ], '', null, $action));
}

it('splits affected mappings on a push to the monorepo branch', function () {
    pushEvent($this->githubApp, 'refs/heads/main');

    $run = SyncRun::sole();
    expect($run->mapping_id)->toBe($this->mapping->id)
        ->and($run->direction)->toBe(Direction::Split)
        ->and($run->trigger)->toBe(Trigger::Push)
        ->and($run->source_sha)->toBe(str_repeat('b', 40));
    Queue::assertPushed(RunSync::class, 1);
});

it('ignores pushes to other branches, unaffected paths, other repositories and disabled auto-split', function () {
    pushEvent($this->githubApp, 'refs/heads/feature');
    pushEvent($this->githubApp, 'refs/heads/main', ['docs/readme.md']);
    pushEvent($this->githubApp, 'refs/heads/main', repo: 'acme/unknown');
    $this->mapping->monorepo->update(['auto_split' => false]);
    pushEvent($this->githubApp, 'refs/heads/main');

    expect(SyncRun::count())->toBe(0);
});

it('splits every mapping on a tag push', function () {
    pushEvent($this->githubApp, 'refs/tags/v1.2.0', []);

    expect(SyncRun::sole())->trigger->toBe(Trigger::Tag)->source_ref->toBe('refs/tags/v1.2.0');
});

it('ignores tag pushes when tag split is off', function () {
    $this->mapping->monorepo->update(['split_tags' => false]);

    pushEvent($this->githubApp, 'refs/tags/v1.2.0');

    expect(SyncRun::count())->toBe(0);
});

it('merges back when a pull request is merged into the target branch', function () {
    pullRequestEvent($this->githubApp, []);

    $run = SyncRun::sole();
    expect($run->direction)->toBe(Direction::Merge)
        ->and($run->trigger)->toBe(Trigger::PullRequestMerged)
        ->and($run->source_ref)->toBe('refs/heads/main')
        ->and($run->source_sha)->toBe(str_repeat('c', 40));
});

it('ignores unmerged, KlickSplit-authored, other-branch and split-only pull requests', function () {
    pullRequestEvent($this->githubApp, [], 'opened');
    pullRequestEvent($this->githubApp, ['merged' => false]);
    pullRequestEvent($this->githubApp, ['head' => ['ref' => 'klicksplit/sync']]);
    pullRequestEvent($this->githubApp, ['base' => ['ref' => 'develop']]);
    $this->mapping->update(['direction' => Direction::Split]);
    pullRequestEvent($this->githubApp, []);

    expect(SyncRun::count())->toBe(0);
});

it('ignores merged pull requests when auto merge-back is off', function () {
    $this->mapping->monorepo->update(['auto_merge_back' => false]);

    pullRequestEvent($this->githubApp, []);

    expect(Mapping::count())->toBe(1)->and(SyncRun::count())->toBe(0);
});
