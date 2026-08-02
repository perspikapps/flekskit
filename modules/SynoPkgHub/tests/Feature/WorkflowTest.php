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

it('defines all 4 workflow steps with a label, description and icon', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $steps = (new Workflow)->getSteps();

    expect($steps)->toHaveCount(4)
        ->and(array_keys($steps))->toBe([1, 2, 3, 4]);

    foreach ($steps as $step) {
        expect($step['label'])->toBeString()->not->toBeEmpty()
            ->and($step['description'])->toBeString()->not->toBeEmpty()
            ->and($step['icon'])->toBeString()->not->toBeEmpty();
    }
});

it('gates step 1 on having a selected repository', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $repo = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;

    expect($workflow->isStepComplete(1))->toBeFalse();

    $workflow->repositoryId = $repo->id;

    expect($workflow->isStepComplete(1))->toBeTrue();
});

it('gates step 2 on a successful import for the selected repository only', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $repoA = PackageGitRepository::factory()->create(['team_id' => $team->id]);
    $repoB = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->repositoryId = $repoA->id;

    expect($workflow->isStepComplete(2))->toBeFalse();

    // A successful import on a different repository must not satisfy the gate.
    ImportLog::create([
        'github_repository_id' => $repoB->id,
        'team_id' => $team->id,
        'release_tag' => 'v1.0.0',
        'triggered_by' => 'webhook',
        'packages_found' => 1,
        'builds_created' => 1,
        'missing_flag' => false,
        'error_message' => null,
    ]);

    expect($workflow->isStepComplete(2))->toBeFalse();

    // A failed import on the selected repository must not satisfy the gate.
    ImportLog::create([
        'github_repository_id' => $repoA->id,
        'team_id' => $team->id,
        'release_tag' => 'v1.0.0',
        'triggered_by' => 'manual',
        'packages_found' => 0,
        'builds_created' => 0,
        'missing_flag' => false,
        'error_message' => 'boom',
    ]);

    expect($workflow->isStepComplete(2))->toBeFalse();

    // Any triggered_by value counts, as long as it succeeded.
    ImportLog::create([
        'github_repository_id' => $repoA->id,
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

it('gates step 3 on a retrieved package for the selected repository only', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $repoA = PackageGitRepository::factory()->create(['team_id' => $team->id]);
    $repoB = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->repositoryId = $repoA->id;

    expect($workflow->isStepComplete(3))->toBeFalse();

    Package::create([
        'github_repository_id' => $repoB->id,
        'name' => 'owner/other',
        'package' => 'owner/other',
        'url' => 'https://github.com/owner/other',
        'description' => 'A package on a different repository',
    ]);

    expect($workflow->isStepComplete(3))->toBeFalse();

    Package::create([
        'github_repository_id' => $repoA->id,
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

it('only exposes a standalone bottom-bar action for steps 2 and 4', function () {
    $workflow = new Workflow;

    expect($workflow->stepHasAction(1))->toBeFalse()
        ->and($workflow->stepHasAction(2))->toBeTrue()
        ->and($workflow->stepHasAction(3))->toBeFalse()
        ->and($workflow->stepHasAction(4))->toBeTrue();
});

it('selects an existing repository only if it belongs to the current team', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $ownRepo = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $otherTeam = Team::factory()->create();
    $otherRepo = PackageGitRepository::factory()->create(['team_id' => $otherTeam->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;

    $workflow->selectRepository($otherRepo->id);
    expect($workflow->repositoryId)->toBeNull();

    $workflow->selectRepository($ownRepo->id);
    expect($workflow->repositoryId)->toBe($ownRepo->id);
});

it('auto-selects the most recently declared repository on mount', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    PackageGitRepository::factory()->create(['team_id' => $team->id, 'created_at' => now()->subDay()]);
    $latest = PackageGitRepository::factory()->create(['team_id' => $team->id, 'created_at' => now()]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->mount();

    expect($workflow->repositoryId)->toBe($latest->id);
});

it('leaves no repository selected on mount when the team has none', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->mount();

    expect($workflow->repositoryId)->toBeNull();
});

it('clamps step navigation within the 1-4 range', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->step = 1;

    $workflow->goToPreviousStep();
    expect($workflow->getCurrentStep())->toBe(1);

    $workflow->goToStep(99);
    expect($workflow->getCurrentStep())->toBe(4);

    $workflow->goToStep(-3);
    expect($workflow->getCurrentStep())->toBe(1);
});

it('refuses to advance past an incomplete step', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $repo = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->step = 1;

    $workflow->goToNextStep();

    expect($workflow->getCurrentStep())->toBe(1);

    $workflow->repositoryId = $repo->id;

    $workflow->goToNextStep();

    expect($workflow->getCurrentStep())->toBe(2);
});

it('has no gate beyond the final catalog token step', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $workflow = new Workflow;
    $workflow->step = 4;

    CatalogToken::factory()->create(['team_id' => $team->id]);

    $workflow->goToNextStep();

    expect($workflow->getCurrentStep())->toBe(4);
});
