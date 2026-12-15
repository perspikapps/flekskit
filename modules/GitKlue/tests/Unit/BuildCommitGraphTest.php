<?php

/**
 * BuildCommitGraph tests
 *
 * @description Verifies the lane-assignment algorithm: linear history stays in
 *              one lane, a branch opens a second, and a merge converges back.
 */

use Modules\GitKlue\Actions\BuildCommitGraph;
use Modules\GitKlue\Tests\TestSupport;
use Tests\TestCase;

uses(TestCase::class);

it('keeps a linear history in a single lane', function () {
    $graph = app(BuildCommitGraph::class)->handle([
        TestSupport::commitListEntry('c3', ['c2']),
        TestSupport::commitListEntry('c2', ['c1']),
        TestSupport::commitListEntry('c1', []),
    ]);

    expect($graph['lane_count'])->toBe(1)
        ->and(collect($graph['nodes'])->pluck('lane')->all())->toBe([0, 0, 0])
        ->and(collect($graph['nodes'])->pluck('row')->all())->toBe([0, 1, 2]);
});

it('opens a second lane for a merge and converges it back', function () {
    // m merges feature (f1) into main (c2); both descend from c1.
    $graph = app(BuildCommitGraph::class)->handle([
        TestSupport::commitListEntry('m', ['c2', 'f1']),
        TestSupport::commitListEntry('c2', ['c1']),
        TestSupport::commitListEntry('f1', ['c1']),
        TestSupport::commitListEntry('c1', []),
    ]);

    $lanes = collect($graph['nodes'])->pluck('lane', 'sha');

    expect($graph['lane_count'])->toBe(2)
        ->and($lanes['m'])->toBe(0)
        ->and($lanes['c2'])->toBe(0)
        ->and($lanes['f1'])->toBe(1)
        // Once both branches are consumed, c1 takes the leftmost free lane again.
        ->and($lanes['c1'])->toBe(0);
});

it('flags merge commits', function () {
    $graph = app(BuildCommitGraph::class)->handle([
        TestSupport::commitListEntry('m', ['a', 'b']),
        TestSupport::commitListEntry('a', []),
        TestSupport::commitListEntry('b', []),
    ]);

    expect(collect($graph['nodes'])->firstWhere('sha', 'm')['is_merge'])->toBeTrue()
        ->and(collect($graph['nodes'])->firstWhere('sha', 'a')['is_merge'])->toBeFalse();
});

it('draws a straight edge within a lane and a curve across lanes', function () {
    $graph = app(BuildCommitGraph::class)->handle([
        TestSupport::commitListEntry('m', ['c2', 'f1']),
        TestSupport::commitListEntry('c2', []),
        TestSupport::commitListEntry('f1', []),
    ]);

    $edges = collect($graph['edges']);

    expect($edges->firstWhere('to', 'c2')['path'])->toStartWith('M ')
        ->and($edges->firstWhere('to', 'c2')['path'])->toContain(' L ')
        ->and($edges->firstWhere('to', 'f1')['path'])->toContain(' C ');
});

it('omits edges to parents outside the fetched window', function () {
    $graph = app(BuildCommitGraph::class)->handle([
        TestSupport::commitListEntry('c2', ['c1-not-fetched']),
    ]);

    expect($graph['edges'])->toBeEmpty()
        ->and($graph['nodes'])->toHaveCount(1);
});

it('assigns a palette token to every lane', function () {
    $graph = app(BuildCommitGraph::class)->handle([
        TestSupport::commitListEntry('m', ['a', 'b']),
        TestSupport::commitListEntry('a', []),
        TestSupport::commitListEntry('b', []),
    ]);

    expect(collect($graph['nodes'])->pluck('lane_token')->filter())->toHaveCount(3)
        ->and(collect($graph['nodes'])->firstWhere('lane', 0)['lane_token'])->toBe('--gitklue-lane-1');
});

it('returns an empty but well-formed graph for no commits', function () {
    $graph = app(BuildCommitGraph::class)->handle([]);

    expect($graph['nodes'])->toBeEmpty()
        ->and($graph['edges'])->toBeEmpty()
        ->and($graph['lane_count'])->toBe(1)
        ->and($graph['height'])->toBeGreaterThan(0);
});
