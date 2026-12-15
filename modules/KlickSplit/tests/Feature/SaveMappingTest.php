<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\KlickSplit\Actions\SaveMapping;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Models\Monorepo;
use Modules\KlickSplit\Tests\Support\Fixtures;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function mappingMonorepo(): Monorepo
{
    return Monorepo::factory()->create(['github_repository_id' => Fixtures::repository('acme/mono')->id]);
}

it('creates a mapping with a normalised path and defaults', function () {
    $monorepo = mappingMonorepo();
    $target = Fixtures::repository('acme/lib');

    $mapping = app(SaveMapping::class)->handle($monorepo, [
        'path' => 'packages\\lib/',
        'target_repository_id' => $target->id,
    ]);

    expect($mapping->path)->toBe('packages/lib')
        ->and($mapping->target_branch)->toBe('main')
        ->and($mapping->direction)->toBe(Direction::Both)
        ->and($mapping->exclude_paths)->toBe(['.*'])
        ->and($mapping->enabled)->toBeTrue();
});

it('updates an existing mapping without tripping over its own path', function () {
    $monorepo = mappingMonorepo();
    $target = Fixtures::repository('acme/lib');
    $mapping = app(SaveMapping::class)->handle($monorepo, ['path' => 'packages/lib', 'target_repository_id' => $target->id]);

    $updated = app(SaveMapping::class)->handle($monorepo, [
        'path' => 'packages/lib',
        'target_repository_id' => $target->id,
        'direction' => Direction::Split,
        'exclude_paths' => ['.*', '', 'docs'],
    ], $mapping);

    expect($updated->id)->toBe($mapping->id)
        ->and($updated->direction)->toBe(Direction::Split)
        ->and($updated->exclude_paths)->toBe(['.*', 'docs']);
});

it('rejects invalid paths', function (string $path) {
    app(SaveMapping::class)->handle(mappingMonorepo(), [
        'path' => $path,
        'target_repository_id' => Fixtures::repository('acme/lib')->id,
    ]);
})->throws(ValidationException::class)->with(['', '/', '/abs/path', 'packages/../secret', '..']);

it('rejects paths overlapping another mapping', function (string $path) {
    $monorepo = mappingMonorepo();
    app(SaveMapping::class)->handle($monorepo, ['path' => 'packages/lib', 'target_repository_id' => Fixtures::repository('acme/lib')->id]);

    app(SaveMapping::class)->handle($monorepo, ['path' => $path, 'target_repository_id' => Fixtures::repository('acme/other')->id]);
})->throws(ValidationException::class, 'overlaps')->with(['packages/lib', 'packages', 'packages/lib/sub']);

it('accepts sibling paths sharing a name prefix', function () {
    $monorepo = mappingMonorepo();
    app(SaveMapping::class)->handle($monorepo, ['path' => 'packages/lib', 'target_repository_id' => Fixtures::repository('acme/lib')->id]);

    $mapping = app(SaveMapping::class)->handle($monorepo, ['path' => 'packages/lib-extra', 'target_repository_id' => Fixtures::repository('acme/lib-extra')->id]);

    expect($mapping->exists)->toBeTrue();
});

it('rejects the monorepo itself as target', function () {
    $monorepo = mappingMonorepo();

    app(SaveMapping::class)->handle($monorepo, ['path' => 'packages/lib', 'target_repository_id' => $monorepo->github_repository_id]);
})->throws(ValidationException::class, 'must differ');
