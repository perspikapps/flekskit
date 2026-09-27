<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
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

function splitRun(Mapping $mapping, Trigger $trigger = Trigger::Manual, ?string $ref = null, ?string $sha = null): SyncRun
{
    return SyncRun::create([
        'mapping_id' => $mapping->id,
        'direction' => Direction::Split,
        'trigger' => $trigger,
        'status' => RunStatus::Queued,
        'source_ref' => $ref,
        'source_sha' => $sha,
    ]);
}

it('initialises an empty target branch with the directory content', function () {
    $mapping = Fixtures::mapping();
    $sha = Fixtures::commit('acme/mono', [
        'README.md' => 'mono',
        'packages/lib/src/Lib.php' => '<?php // lib',
        'packages/lib/.gitattributes' => 'dot',
        'packages/other/x.txt' => 'other',
    ]);

    $run = app(SplitSubtree::class)->handle(splitRun($mapping));

    expect($run->status)->toBe(RunStatus::Succeeded)
        ->and($run->source_sha)->toBe($sha)
        ->and($run->pull_request_url)->toBeNull()
        ->and(Fixtures::files('acme/lib', 'refs/heads/main'))->toBe(['src/Lib.php' => '<?php // lib'])
        ->and($mapping->fresh()->last_split_sha)->toBe($sha);
});

it('proposes changes through a pull request and keeps excluded target files', function () {
    $mapping = Fixtures::mapping();
    Fixtures::commit('acme/lib', ['src/Lib.php' => 'old', '.github/workflows/ci.yml' => 'ci']);
    $targetHead = Fixtures::head('acme/lib', 'refs/heads/main');
    Fixtures::commit('acme/mono', ['packages/lib/src/Lib.php' => 'new', 'packages/lib/src/Extra.php' => 'extra']);

    Http::fake([
        'api.github.com/repos/acme/lib/pulls?*' => Http::response([]),
        'api.github.com/repos/acme/lib/pulls' => Http::response(['number' => 7, 'html_url' => 'https://github.com/acme/lib/pull/7'], 201),
    ]);

    $run = app(SplitSubtree::class)->handle(splitRun($mapping));

    expect($run->status)->toBe(RunStatus::Succeeded)
        ->and($run->pull_request_url)->toBe('https://github.com/acme/lib/pull/7')
        ->and(Fixtures::head('acme/lib', 'refs/heads/main'))->toBe($targetHead)
        ->and(Fixtures::files('acme/lib', 'refs/heads/klicksplit/sync'))->toBe([
            '.github/workflows/ci.yml' => 'ci',
            'src/Extra.php' => 'extra',
            'src/Lib.php' => 'new',
        ])
        ->and(Fixtures::git(['--git-dir='.Fixtures::$root.'/remotes/acme/lib.git', 'rev-parse', 'klicksplit/sync^']))->toBe($targetHead)
        ->and(Fixtures::git(['--git-dir='.Fixtures::$root.'/remotes/acme/lib.git', 'log', '-1', '--format=%B', 'klicksplit/sync']))
        ->toContain('KlickSplit-Source: acme/mono@');

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request['head'] === 'klicksplit/sync'
        && $request['base'] === 'main'
        && $request->header('Authorization')[0] === 'Bearer '.Fixtures::TOKEN);
});

it('ends as a no-op when the target already holds the directory content', function () {
    $mapping = Fixtures::mapping();
    Fixtures::commit('acme/mono', ['packages/lib/a.txt' => 'a']);
    Fixtures::commit('acme/lib', ['a.txt' => 'a']);

    Http::fake();

    $run = app(SplitSubtree::class)->handle(splitRun($mapping));

    expect($run->status)->toBe(RunStatus::Noop)
        ->and(Fixtures::head('acme/lib', 'refs/heads/klicksplit/sync'))->toBeNull();

    Http::assertNothingSent();
});

it('tags the split content on the target for a tag push', function () {
    $mapping = Fixtures::mapping();
    Fixtures::commit('acme/lib', ['a.txt' => 'old']);
    $sha = Fixtures::commit('acme/mono', ['packages/lib/a.txt' => 'v1']);
    Fixtures::tag('acme/mono', 'v1.0.0', $sha);

    $run = app(SplitSubtree::class)->handle(splitRun($mapping, Trigger::Tag, 'refs/tags/v1.0.0', $sha));

    expect($run->status)->toBe(RunStatus::Succeeded)
        ->and(Fixtures::files('acme/lib', 'refs/tags/v1.0.0'))->toBe(['a.txt' => 'v1']);
});

it('marks the run as failed with a redacted log when git fails', function () {
    $mapping = Fixtures::mapping(['path' => 'packages/missing']);
    Fixtures::commit('acme/mono', ['packages/lib/a.txt' => 'a']);

    expect(fn () => app(SplitSubtree::class)->handle(splitRun($mapping)))
        ->toThrow(RuntimeException::class, "Path 'packages/missing' does not exist");

    $run = SyncRun::first();

    expect($run->status)->toBe(RunStatus::Failed)
        ->and($run->finished_at)->not->toBeNull()
        ->and($run->log)->toContain('$ git fetch')
        ->and($run->log)->not->toContain(Fixtures::TOKEN)
        ->and($run->log)->not->toContain(base64_encode('x-access-token:'.Fixtures::TOKEN));
});
