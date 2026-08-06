<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Actions\ToggleRepositoryWatch;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('enables and disables automated watching for a repository', function () {
    $repository = PackageGitRepository::factory()->create(['watch_enabled' => true]);

    (new ToggleRepositoryWatch)->handle($repository, false);

    expect($repository->fresh()->watch_enabled)->toBeFalse();

    (new ToggleRepositoryWatch)->handle($repository, true);

    expect($repository->fresh()->watch_enabled)->toBeTrue();
});
