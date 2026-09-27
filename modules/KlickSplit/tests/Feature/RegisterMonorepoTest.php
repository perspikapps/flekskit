<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\KlickSplit\Actions\RegisterMonorepo;
use Modules\KlickSplit\Tests\Support\Fixtures;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('registers a repository as a team monorepo', function () {
    $team = Team::factory()->create();
    $repository = Fixtures::repository('acme/mono');

    $monorepo = app(RegisterMonorepo::class)->handle($team->id, $repository->id, [
        'branch' => 'develop',
        'split_tags' => false,
        'team_id' => 999,
    ]);

    expect($monorepo->team_id)->toBe($team->id)
        ->and($monorepo->repository->is($repository))->toBeTrue()
        ->and($monorepo->branch)->toBe('develop')
        ->and($monorepo->split_tags)->toBeFalse()
        ->and($team->klicksplitMonorepos()->count())->toBe(1);
});

it('rejects an unknown repository', function () {
    app(RegisterMonorepo::class)->handle(Team::factory()->create()->id, 424242);
})->throws(ValidationException::class);

it('rejects registering the same repository twice for a team', function () {
    $team = Team::factory()->create();
    $repository = Fixtures::repository('acme/mono');

    app(RegisterMonorepo::class)->handle($team->id, $repository->id);
    app(RegisterMonorepo::class)->handle($team->id, $repository->id);
})->throws(ValidationException::class, 'already registered');
