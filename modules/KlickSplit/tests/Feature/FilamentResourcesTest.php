<?php

use App\Models\Team;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages\CreateMonorepo;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages\EditMonorepo;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages\ListMonorepos;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\RelationManagers\MappingsRelationManager;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\SyncRunResource\Pages\ListSyncRuns;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\SyncRunResource\Pages\ViewSyncRun;
use Modules\KlickSplit\Jobs\RunSync;
use Modules\KlickSplit\Models\Mapping;
use Modules\KlickSplit\Models\Monorepo;
use Modules\KlickSplit\Models\SyncRun;
use Modules\KlickSplit\Tests\Support\Fixtures;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Create records owned by another team: Filament assigns records created
 * while a tenant is set to that tenant.
 */
function outsideTenant(Closure $create): mixed
{
    $tenant = Filament::getTenant();
    Filament::setTenant(null);

    try {
        return $create();
    } finally {
        Filament::setTenant($tenant);
    }
}

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->team = Team::factory()->create(['user_id' => $this->user->id]);
    $this->actingAs($this->user);
    Filament::setCurrentPanel('app');
    Filament::setTenant($this->team);
    Filament::getPanel('app')->boot();
});

it('lists only the current team monorepos', function () {
    $mine = Monorepo::factory()->create(['team_id' => $this->team->id, 'github_repository_id' => Fixtures::repository('acme/mine')->id]);
    $theirs = outsideTenant(fn () => Monorepo::factory()->create(['github_repository_id' => Fixtures::repository('acme/theirs')->id]));

    Livewire::test(ListMonorepos::class)
        ->loadTable()
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);
});

it('registers a monorepo from a repository visible to the team', function () {
    $repository = Fixtures::visibleTo(Fixtures::repository('acme/mono'), $this->team);

    Livewire::test(CreateMonorepo::class)
        ->fillForm(['github_repository_id' => $repository->id, 'branch' => 'trunk'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Monorepo::sole())
        ->team_id->toBe($this->team->id)
        ->github_repository_id->toBe($repository->id)
        ->branch->toBe('trunk');
});

it('only offers repositories visible to the team', function () {
    $visible = Fixtures::visibleTo(Fixtures::repository('acme/visible'), $this->team);
    Fixtures::repository('acme/hidden');

    expect(MonorepoResource::visibleRepositoriesQuery()->pluck('full_name', 'id')->all())
        ->toBe([$visible->id => 'acme/visible']);
});

it('creates a mapping and queues manual syncs from the relation manager', function () {
    $monorepo = Monorepo::factory()->create([
        'team_id' => $this->team->id,
        'github_repository_id' => Fixtures::visibleTo(Fixtures::repository('acme/mono'), $this->team)->id,
    ]);
    $target = Fixtures::visibleTo(Fixtures::repository('acme/lib'), $this->team);

    $component = Livewire::test(MappingsRelationManager::class, ['ownerRecord' => $monorepo, 'pageClass' => EditMonorepo::class])
        ->callAction(TestAction::make('create')->table(), [
            'path' => 'packages/lib/',
            'target_repository_id' => $target->id,
            'target_branch' => 'main',
            'direction' => Direction::Both->value,
            'exclude_paths' => ['.*'],
            'enabled' => true,
        ])
        ->assertHasNoErrors();

    $mapping = Mapping::sole();
    expect($mapping->path)->toBe('packages/lib');

    $component
        ->callAction(TestAction::make('split')->table($mapping))
        ->callAction(TestAction::make('merge')->table($mapping));

    expect(SyncRun::orderBy('id')->pluck('direction')->all())->toBe([Direction::Split, Direction::Merge]);
    Queue::assertPushed(RunSync::class, 2);
});

it('queues every split mapping with split all', function () {
    $monorepo = Monorepo::factory()->create(['team_id' => $this->team->id, 'github_repository_id' => Fixtures::repository('acme/mono')->id]);
    Mapping::factory()->for($monorepo)->create(['path' => 'a']);
    Mapping::factory()->for($monorepo)->create(['path' => 'b', 'direction' => Direction::Merge]);

    Livewire::test(EditMonorepo::class, ['record' => $monorepo->getRouteKey()])
        ->callAction('splitAll');

    expect(SyncRun::sole())->trigger->toBe(Trigger::Manual)->direction->toBe(Direction::Split);
});

it('shows only the team sync runs and retries failed ones', function () {
    $mine = SyncRun::create([
        'mapping_id' => Mapping::factory()->for(Monorepo::factory()->state(['team_id' => $this->team->id]))->create()->id,
        'direction' => Direction::Split,
        'trigger' => Trigger::Push,
        'status' => RunStatus::Failed,
        'source_ref' => 'refs/heads/main',
        'log' => '$ git fetch',
    ]);
    $theirs = SyncRun::create([
        'mapping_id' => outsideTenant(fn () => Mapping::factory()->create())->id,
        'direction' => Direction::Split,
        'trigger' => Trigger::Push,
        'status' => RunStatus::Succeeded,
    ]);

    Livewire::test(ListSyncRuns::class)
        ->loadTable()
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);

    Livewire::test(ViewSyncRun::class, ['record' => $mine->getRouteKey()])
        ->assertSee('$ git fetch')
        ->callAction('retry');

    expect(SyncRun::where('mapping_id', $mine->mapping_id)->latest('id')->first())
        ->status->toBe(RunStatus::Queued)
        ->source_ref->toBe('refs/heads/main');
});
