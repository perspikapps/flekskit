<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\KlickSplit\Actions\MergeBackTarget;
use Modules\KlickSplit\Actions\SplitSubtree;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\SyncRun;
use Modules\KlickSplit\Tests\Support\Fixtures;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(fn () => Fixtures::boot());
afterEach(fn () => Fixtures::cleanup());

function mergeRun(Mapping $mapping, ?string $sha = null): SyncRun
{
    return SyncRun::create([
        'mapping_id' => $mapping->id,
        'direction' => Direction::Merge,
        'trigger' => Trigger::PullRequestMerged,
        'status' => RunStatus::Queued,
        'source_ref' => 'refs/heads/main',
        'source_sha' => $sha,
    ]);
}

it('merges the target content back into the monorepo directory through a pull request', function () {
    $mapping = Fixtures::mapping();
    $monoHead = Fixtures::commit('acme/mono', [
        'README.md' => 'mono',
        'packages/lib/a.txt' => 'old',
        'packages/lib/gone.txt' => 'gone',
        'packages/lib/.gitattributes' => 'mono-dot',
    ]);
    $targetSha = Fixtures::commit('acme/lib', ['a.txt' => 'new', 'b.txt' => 'b', '.github/ci.yml' => 'ci']);

    Http::fake([
        'api.github.com/repos/acme/mono/pulls?*' => Http::response([]),
        'api.github.com/repos/acme/mono/pulls' => Http::response(['html_url' => 'https://github.com/acme/mono/pull/3'], 201),
    ]);

    $run = app(MergeBackTarget::class)->handle(mergeRun($mapping, $targetSha));

    expect($run->status)->toBe(RunStatus::Succeeded)
        ->and($run->source_sha)->toBe($targetSha)
        ->and($run->pull_request_url)->toBe('https://github.com/acme/mono/pull/3')
        ->and(Fixtures::head('acme/mono', 'refs/heads/main'))->toBe($monoHead)
        ->and(Fixtures::files('acme/mono', 'refs/heads/klicksplit/merge-lib'))->toBe([
            'README.md' => 'mono',
            'packages/lib/.gitattributes' => 'mono-dot',
            'packages/lib/a.txt' => 'new',
            'packages/lib/b.txt' => 'b',
        ])
        ->and($mapping->fresh()->last_merged_sha)->toBe($targetSha);
});

it('ends as a no-op when the monorepo directory already matches the target', function () {
    $mapping = Fixtures::mapping();
    Fixtures::commit('acme/mono', ['packages/lib/a.txt' => 'a']);
    Fixtures::commit('acme/lib', ['a.txt' => 'a', '.github/ci.yml' => 'ci']);

    Http::fake();

    expect(app(MergeBackTarget::class)->handle(mergeRun($mapping))->status)->toBe(RunStatus::Noop);

    Http::assertNothingSent();
});

it('does not loop: splitting a merged-back change is a no-op', function () {
    $mapping = Fixtures::mapping();
    Fixtures::commit('acme/mono', ['packages/lib/a.txt' => 'old']);
    Fixtures::commit('acme/lib', ['a.txt' => 'new']);

    Http::fake(['api.github.com/*' => Http::sequence()
        ->push([])
        ->push(['html_url' => 'https://github.com/acme/mono/pull/1'], 201)]);

    app(MergeBackTarget::class)->handle(mergeRun($mapping));

    // Merge the KlickSplit PR into the monorepo main branch.
    $merged = Fixtures::head('acme/mono', 'refs/heads/klicksplit/merge-lib');
    Fixtures::git(['--git-dir='.Fixtures::$root.'/remotes/acme/mono.git', 'update-ref', 'refs/heads/main', $merged]);

    $split = SyncRun::create([
        'mapping_id' => $mapping->id,
        'direction' => Direction::Split,
        'trigger' => Trigger::Push,
        'status' => RunStatus::Queued,
    ]);

    expect(app(SplitSubtree::class)->handle($split)->status)->toBe(RunStatus::Noop);
});
