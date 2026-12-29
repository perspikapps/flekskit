<?php

use App\Models\Team;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages\ListPackages;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\Pages\ViewPackage;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource\RelationManagers\BuildsRelationManager;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->owningTeam = Team::factory()->create();
    $this->grantedTeam = Team::factory()->create();

    $repository = PackageGitRepository::factory()->create(['team_id' => $this->owningTeam->id]);
    CatalogGrant::factory()->create([
        'package_git_repository_id' => $repository->id,
        'granted_team_id' => $this->grantedTeam->id,
        'enabled' => true,
    ]);

    $this->package = Package::create([
        'github_repository_id' => $repository->id,
        'name' => 'demo',
        'package' => 'owner/demo',
        'url' => 'https://github.com/owner/demo',
    ]);
    $version = Version::create(['package_id' => $this->package->id, 'version' => '1.0.0', 'upstream_version' => '1.0.0']);
    $firmware = Firmware::create(['build' => 72806, 'version' => '7.2', 'type' => 'release']);
    $this->build = Build::create([
        'version_id' => $version->id,
        'firmware_id' => $firmware->id,
        'asset_id' => '1',
        'url' => 'https://example.com/demo.spk',
        'active' => true,
    ]);

    $this->workAs = function (Team $team): void {
        $this->actingAs(User::findOrFail($team->user_id));
        Filament::setCurrentPanel(Filament::getPanel('app'));
        Filament::setTenant($team);
    };
});

it('shows a shared package to the granted team but does not let it delete it', function () {
    ($this->workAs)($this->grantedTeam);

    Livewire::test(ListPackages::class)
        ->assertCanSeeTableRecords([$this->package])
        ->selectTableRecords([$this->package])
        ->callAction(TestAction::make('delete')->table()->bulk());

    $this->assertModelExists($this->package);
});

it('lets the owning team delete its package', function () {
    ($this->workAs)($this->owningTeam);

    Livewire::test(ListPackages::class)
        ->selectTableRecords([$this->package])
        ->callAction(TestAction::make('delete')->table()->bulk());

    $this->assertModelMissing($this->package);
});

it('only lets the owning team switch a build off', function (string $team, bool $activeAfter) {
    ($this->workAs)($this->{$team});

    Livewire::test(BuildsRelationManager::class, ['ownerRecord' => $this->package, 'pageClass' => ViewPackage::class])
        ->call('updateTableColumnState', 'active', (string) $this->build->id, false);

    expect((bool) $this->build->fresh()->active)->toBe($activeAfter);
})->with([
    'granted team' => ['grantedTeam', true],
    'owning team' => ['owningTeam', false],
]);
