<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\KlickSplit\Actions\ResolveAffectedMappings;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\Monorepo;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function affectedPaths(Monorepo $monorepo, array $payload): array
{
    return app(ResolveAffectedMappings::class)->handle($monorepo, $payload)->pluck('path')->sort()->values()->all();
}

beforeEach(function () {
    $this->monorepo = Monorepo::factory()->create();
    Mapping::factory()->for($this->monorepo)->create(['path' => 'packages/a']);
    Mapping::factory()->for($this->monorepo)->create(['path' => 'packages/b']);
    Mapping::factory()->for($this->monorepo)->create(['path' => 'packages/merge-only', 'direction' => Direction::Merge]);
    Mapping::factory()->for($this->monorepo)->create(['path' => 'packages/disabled', 'enabled' => false]);
});

it('selects split mappings touched by the pushed commits', function () {
    expect(affectedPaths($this->monorepo, ['commits' => [
        ['added' => ['packages/a/new.php'], 'modified' => [], 'removed' => []],
        ['added' => [], 'modified' => ['README.md', 'packages/merge-only/x'], 'removed' => ['packages/disabled/y']],
    ]]))->toBe(['packages/a']);
});

it('does not match a sibling directory sharing a name prefix', function () {
    expect(affectedPaths($this->monorepo, ['commits' => [
        ['added' => ['packages/ab/file.php'], 'modified' => [], 'removed' => []],
    ]]))->toBe([]);
});

it('selects every split mapping when the payload cannot list all changes', function (array $payload) {
    expect(affectedPaths($this->monorepo, $payload))->toBe(['packages/a', 'packages/b']);
})->with([
    'forced push' => [['forced' => true, 'commits' => [['modified' => ['README.md']]]]],
    'no commits' => [['commits' => []]],
    'truncated' => [['commits' => array_fill(0, ResolveAffectedMappings::PAYLOAD_COMMIT_LIMIT, ['modified' => ['README.md']])]],
]);
