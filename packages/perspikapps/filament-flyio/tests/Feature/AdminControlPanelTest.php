<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Perspikapps\FilamentFlyio\Pages\FlyTokenPage;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\CreateFlyAccount;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\EditFlyAccount;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\ListFlyAccounts;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\ManageFlyApp;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource\Pages\ManageFlyApps;
use Perspikapps\FilamentFlyio\Widgets\CertificatesTableWidget;
use Perspikapps\FilamentFlyio\Widgets\IpAddressesTableWidget;
use Perspikapps\FilamentFlyio\Widgets\MachinesTableWidget;
use Perspikapps\FilamentFlyio\Widgets\SecretsTableWidget;
use Perspikapps\FilamentFlyio\Widgets\VolumesTableWidget;
use Perspikapps\LaravelFlyio\Client\FlyClient;
use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant(null);
    $this->account = FlyAccount::factory()->create(['name' => 'Platform']);
    $this->widget = ['accountId' => $this->account->id, 'app' => 'weather'];
});

it('registers the control panel on the admin panel only', function () {
    expect(Filament::getPanel('admin')->getResources())->toContain(FlyAccountResource::class)
        ->and(Filament::getPanel('admin')->getPages())->not->toContain(FlyTokenPage::class)
        ->and(Filament::getPanel('app')->getResources())->not->toContain(FlyAccountResource::class)
        ->and(Filament::getPanel('app')->getPages())->toContain(FlyTokenPage::class);
});

it('keeps non-admins out of the admin panel', function () {
    $this->actingAs(User::factory()->create())
        ->get(FlyAccountResource::getUrl('index', panel: 'admin'))
        ->assertRedirect('/app');
});

it('lists every account with its owner and creates platform accounts', function () {
    $team = Team::factory()->create(['name' => 'Acme team']);
    $tenantAccount = FlyAccount::factory()->ownedBy($team)->create();

    Livewire::test(ListFlyAccounts::class)
        ->assertCanSeeTableRecords([$this->account, $tenantAccount])
        ->assertSee('Acme team');

    Livewire::test(CreateFlyAccount::class)
        ->fillForm(['name' => 'Second', 'org_slug' => 'ops', 'api_token' => 'tok', 'network' => '', 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(FlyAccount::where('name', 'Second')->sole())->isPlatform()->toBeTrue()->network->toBeNull();
});

it('edits accounts without re-showing or losing the token', function () {
    Livewire::test(EditFlyAccount::class, ['record' => $this->account->getRouteKey()])
        ->assertFormSet(['api_token' => null, 'org_slug' => 'kontext-test'])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->account->fresh())->name->toBe('Renamed')->api_token->toBe('fly-test-token');
});

it('lists the apps of an account and deletes one', function () {
    Http::fake([
        'api.machines.dev/v1/apps?org_slug=kontext-test' => Http::response(['apps' => [['name' => 'weather', 'machine_count' => 2, 'network' => 'default']]]),
        'api.machines.dev/v1/apps/weather' => Http::response([], 202),
    ]);

    Livewire::test(ManageFlyApps::class, ['record' => $this->account->getRouteKey()])
        ->assertSee('weather')
        ->callTableAction('deleteApp', 'weather')
        ->assertNotified('weather deleted');

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_ends_with($request->url(), '/apps/weather'));
});

it('renders the app control panel tabs', function () {
    Http::fake(['*' => Http::response([])]);

    Livewire::test(ManageFlyApp::class, ['record' => $this->account->getRouteKey(), 'app' => 'weather'])
        ->assertSee(['Machines', 'Secrets', 'IP addresses', 'Volumes', 'Certificates']);
});

it('rejects invalid app names', function () {
    Livewire::test(ManageFlyApp::class, ['record' => $this->account->getRouteKey(), 'app' => '../etc'])->assertNotFound();
});

it('lists machines and runs lifecycle actions', function () {
    Http::fake([
        'api.machines.dev/v1/apps/weather/machines' => Http::response([['id' => 'm-1', 'name' => 'web', 'state' => 'started', 'region' => 'cdg', 'config' => ['image' => 'img:1']]]),
        'api.machines.dev/v1/apps/weather/machines/m-1*' => Http::response([]),
        'api.fly.io/api/v1/apps/weather/logs*' => Http::response(['data' => [['attributes' => ['timestamp' => 't', 'message' => 'booted']]]]),
    ]);

    Livewire::test(MachinesTableWidget::class, $this->widget)
        ->assertSee(['m-1', 'img:1'])
        ->callTableAction('stop', 'm-1')
        ->assertNotified('Machine stopped')
        ->callTableAction('restart', 'm-1')
        ->callTableAction('destroy', 'm-1');

    Livewire::test(MachinesTableWidget::class, $this->widget)
        ->mountTableAction('logs', 'm-1')
        ->assertMountedActionModalSee('booted');

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/machines/m-1/stop'));
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/machines/m-1/restart'));
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && str_contains($request->url(), '/machines/m-1'));
});

it('sets and unsets secrets without ever showing values', function () {
    Http::fake([FlyClient::GRAPHQL_URL => Http::response(['data' => ['app' => ['secrets' => [['name' => 'API_KEY', 'createdAt' => null]]]]])]);

    Livewire::test(SecretsTableWidget::class, $this->widget)
        ->assertSee('API_KEY')
        ->callTableAction('setSecret', data: ['key' => 'NEW_KEY', 'value' => 'shh'])
        ->assertHasNoTableActionErrors()
        ->callTableAction('unset', 'API_KEY');

    Http::assertSent(fn (Request $request) => str_contains($request['query'], '{ setSecrets(') && $request['variables']['input']['secrets'] === [['key' => 'NEW_KEY', 'value' => 'shh']]);
    Http::assertSent(fn (Request $request) => str_contains($request['query'], 'unsetSecrets') && $request['variables']['input']['keys'] === ['API_KEY']);
});

it('allocates and releases IP addresses', function () {
    Http::fake([FlyClient::GRAPHQL_URL => Http::response(['data' => ['app' => ['ipAddresses' => ['nodes' => [['id' => 'ip1', 'address' => '2a09::1', 'type' => 'V6', 'region' => 'global']]]]]])]);

    Livewire::test(IpAddressesTableWidget::class, $this->widget)
        ->assertSee('2a09::1')
        ->callTableAction('allocate', data: ['type' => 'private_v6', 'region' => ''])
        ->callTableAction('release', '2a09::1');

    Http::assertSent(fn (Request $request) => str_contains($request['query'], 'allocateIpAddress') && $request['variables']['input'] === ['appId' => 'weather', 'type' => 'private_v6']);
    Http::assertSent(fn (Request $request) => str_contains($request['query'], 'releaseIpAddress') && $request['variables']['input']['ip'] === '2a09::1');
});

it('renders volumes and certificates read-only', function () {
    Http::fake([
        'api.machines.dev/v1/apps/weather/volumes' => Http::response([['id' => 'vol_1', 'name' => 'data', 'size_gb' => 3, 'region' => 'cdg', 'state' => 'created']]),
        FlyClient::GRAPHQL_URL => Http::response(['data' => ['app' => ['certificates' => ['nodes' => [['hostname' => 'mcp.acme.dev', 'clientStatus' => 'Ready']]]]]]),
    ]);

    Livewire::test(VolumesTableWidget::class, $this->widget)->assertSee(['data', 'vol_1']);
    Livewire::test(CertificatesTableWidget::class, $this->widget)->assertSee(['mcp.acme.dev', 'Ready']);
});

it('shows API failures as notifications instead of errors', function () {
    Http::fake(['*' => Http::response(['error' => 'unauthorized'], 401)]);

    Livewire::test(MachinesTableWidget::class, $this->widget)
        ->assertOk()
        ->assertNotified('Fly.io request failed');
});
