<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Pages\Workflow;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('defines all 5 workflow steps with a label, description and icon', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $steps = (new Workflow)->getSteps();

    expect($steps)->toHaveCount(5)
        ->and(array_keys($steps))->toBe([1, 2, 3, 4, 5]);

    foreach ($steps as $step) {
        expect($step['label'])->toBeString()->not->toBeEmpty()
            ->and($step['description'])->toBeString()->not->toBeEmpty()
            ->and($step['icon'])->toBeString()->not->toBeEmpty();
    }
});

it('gates step 1 on at least one imported repository', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;

    expect($workflow->isStepComplete(1))->toBeFalse();

    PackageGitRepository::factory()->create(['team_id' => $team->id]);

    expect($workflow->isStepComplete(1))->toBeTrue();
});

it('gates step 2 on at least one successful import log', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $repo = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;

    ImportLog::create([
        'github_repository_id' => $repo->id,
        'team_id' => $team->id,
        'release_tag' => 'v1.0.0',
        'triggered_by' => 'manual',
        'packages_found' => 0,
        'builds_created' => 0,
        'missing_flag' => false,
        'error_message' => 'boom',
    ]);

    expect($workflow->isStepComplete(2))->toBeFalse();

    ImportLog::create([
        'github_repository_id' => $repo->id,
        'team_id' => $team->id,
        'release_tag' => 'v1.0.1',
        'triggered_by' => 'manual',
        'packages_found' => 1,
        'builds_created' => 1,
        'missing_flag' => false,
        'error_message' => null,
    ]);

    expect($workflow->isStepComplete(2))->toBeTrue();
});

it('gates step 3 on at least one retrieved package', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $repo = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;

    expect($workflow->isStepComplete(3))->toBeFalse();

    Package::create([
        'github_repository_id' => $repo->id,
        'name' => 'owner/repo',
        'package' => 'owner/repo',
        'url' => 'https://github.com/owner/repo',
        'description' => 'A package',
    ]);

    expect($workflow->isStepComplete(3))->toBeTrue();
});

it('gates step 4 on at least one generated token', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;

    expect($workflow->isStepComplete(4))->toBeFalse();

    CatalogToken::factory()->create(['team_id' => $team->id]);

    expect($workflow->isStepComplete(4))->toBeTrue();
});

it('has no gate on the final analytics step', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    expect((new Workflow)->isStepComplete(5))->toBeTrue();
});

it('only exposes a standalone action for steps 1 and 4', function () {
    $workflow = new Workflow;

    expect($workflow->stepHasAction(1))->toBeTrue()
        ->and($workflow->stepHasAction(2))->toBeFalse()
        ->and($workflow->stepHasAction(3))->toBeFalse()
        ->and($workflow->stepHasAction(4))->toBeTrue()
        ->and($workflow->stepHasAction(5))->toBeFalse();
});

it('clamps step navigation within the 1-5 range', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->step = 1;

    $workflow->goToPreviousStep();
    expect($workflow->getCurrentStep())->toBe(1);

    $workflow->goToStep(99);
    expect($workflow->getCurrentStep())->toBe(5);

    $workflow->goToStep(-3);
    expect($workflow->getCurrentStep())->toBe(1);
});

it('refuses to advance past an incomplete step', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->step = 1;

    $workflow->goToNextStep();

    expect($workflow->getCurrentStep())->toBe(1);

    PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $workflow->goToNextStep();

    expect($workflow->getCurrentStep())->toBe(2);
});
