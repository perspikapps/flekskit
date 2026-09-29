<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Enums\Runtime;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages\CreateFlyAccount;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages\EditFlyAccount;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages\ListFlyAccounts;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\CreateMcpServer;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\RuntimeHost;
use Tests\TestCase;

use function Modules\Kontext\Tests\teamMember;

require_once __DIR__.'/../Helpers.php';

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    [$this->owner, $this->team] = teamMember();
    $this->actingAs($this->owner);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    Filament::setTenant($this->team);
});

it('lets the team owner connect a Fly.io account', function () {
    Livewire::test(CreateFlyAccount::class)
        ->fillForm([
            'name' => 'Acme prod',
            'credentials' => ['org_slug' => 'acme', 'api_token' => 'FlyV1 fm2_secret'],
            'region' => 'cdg',
            'network' => 'flycast',
            'max_containers' => 10,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $host = RuntimeHost::sole();
    expect($host)
        ->team_id->toBe($this->team->id)
        ->driver->toBe(DriverType::Fly)
        ->endpoint->toBe('https://api.machines.dev/v1')
        ->network->toBe('flycast')
        ->is_builder->toBeFalse()
        ->credentials->toBe(['org_slug' => 'acme', 'api_token' => 'FlyV1 fm2_secret']);
});

it('never re-shows the token and keeps it when left blank', function () {
    $host = RuntimeHost::factory()->fly()->forTeam($this->team->id)->create();

    Livewire::test(EditFlyAccount::class, ['record' => $host->getRouteKey()])
        ->assertFormSet(['credentials.org_slug' => 'kontext-test', 'credentials.api_token' => null])
        ->fillForm(['name' => 'Renamed', 'credentials.org_slug' => 'acme-2'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($host->fresh())
        ->name->toBe('Renamed')
        ->team_id->toBe($this->team->id)
        ->credentials->toBe(['api_token' => 'fly-test-token', 'org_slug' => 'acme-2']);
});

it('only lists the tenant\'s own accounts', function () {
    $mine = RuntimeHost::factory()->fly()->forTeam($this->team->id)->create();
    $theirs = RuntimeHost::factory()->fly()->forTeam(Team::factory()->create()->id)->create();
    $platform = RuntimeHost::factory()->fly()->create();

    Livewire::test(ListFlyAccounts::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs, $platform]);
});

it('restricts account management to the team owner', function () {
    $member = User::factory()->create();
    $this->actingAs($member);

    expect(FlyAccountResource::canViewAny())->toBeFalse()
        ->and(FlyAccountResource::canCreate())->toBeFalse();

    $this->actingAs($this->owner);
    $foreign = RuntimeHost::factory()->fly()->forTeam(Team::factory()->create()->id)->create();

    expect(FlyAccountResource::canViewAny())->toBeTrue()
        ->and(FlyAccountResource::canEdit($foreign))->toBeFalse();
});

it('refuses to delete an account that still runs machines', function () {
    $host = RuntimeHost::factory()->fly()->forTeam($this->team->id)->create();
    Deployment::factory()->create(['host_id' => $host->id, 'status' => DeploymentStatus::Healthy]);

    Livewire::test(ListFlyAccounts::class)
        ->callTableAction('remove', $host)
        ->assertNotified('Cannot delete host');

    expect(RuntimeHost::find($host->id))->not->toBeNull();
});

it('offers only platform hosts and the team\'s own accounts as runtime hosts', function () {
    $mine = RuntimeHost::factory()->fly()->forTeam($this->team->id)->create(['name' => 'mine']);
    $platform = RuntimeHost::factory()->create(['name' => 'platform']);
    RuntimeHost::factory()->fly()->forTeam(Team::factory()->create()->id)->create(['name' => 'theirs']);

    Livewire::test(CreateMcpServer::class)
        ->fillForm(['runtime' => Runtime::Container->value, 'source' => ['type' => 'npm']])
        ->assertFormFieldExists('source.preferred_host_id', function (Select $field) use ($mine, $platform) {
            return $field->getOptions() === [$mine->id => 'mine (your Fly.io account)', $platform->id => 'platform'];
        });
});
