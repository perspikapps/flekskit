<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\Runtime;
use Modules\Kontext\Enums\ToolHandler;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\CreateRuntimeHost;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\EditRuntimeHost;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\ListRuntimeHosts;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\CreateMcpServer;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\EditMcpServer;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\ListMcpServers;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\Pages\ViewMcpServer;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers\ApiKeysRelationManager;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers\DeploymentsRelationManager;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers\ToolsRelationManager;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\RequestLogResource\Pages\ListRequestLogs;
use Modules\Kontext\Models\ApiKey;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RequestLog;
use Modules\Kontext\Models\RuntimeHost;
use Modules\Kontext\Models\ServerEnv;
use Modules\Kontext\Models\ServerSource;
use Modules\Kontext\Models\Tool;
use Modules\Kontext\Runtime\Fake\FakeDriver;
use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Tests\TestCase;

use function Modules\Kontext\Tests\teamMember;

require_once __DIR__.'/../Helpers.php';

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    [$this->user, $this->team] = teamMember();
    $this->actingAs($this->user);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    Filament::setTenant($this->team);
});

it('lists only the tenant\'s servers', function () {
    $mine = McpServer::factory()->create(['team_id' => $this->team->id]);
    $theirs = McpServer::factory()->create();
    RequestLog::factory()->create(['server_id' => $mine->id]);

    Livewire::test(ListMcpServers::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);
});

it('creates a built-in server through the form', function () {
    Livewire::test(CreateMcpServer::class)
        ->fillForm([
            'name' => 'Docs Helper',
            'visibility' => 'public',
            'auth_mode' => 'api_key',
            'runtime' => Runtime::Builtin->value,
            'version' => '1.0.0',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(McpServer::sole())->slug->toBe('docs-helper')->team_id->toBe($this->team->id);
});

it('creates a container server with its source and encrypted env vars', function () {
    Livewire::test(CreateMcpServer::class)
        ->fillForm([
            'name' => 'Everything',
            'visibility' => 'private',
            'auth_mode' => 'api_key',
            'runtime' => Runtime::Container->value,
            'version' => '1.0.0',
            'is_active' => true,
            'source' => ['type' => 'npm', 'package' => '@modelcontextprotocol/server-everything', 'version' => 'latest', 'size' => 'small'],
            'envVars' => [['key' => 'API_TOKEN', 'value' => 'shh', 'is_secret' => true]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $server = McpServer::sole();
    expect($server->source->package)->toBe('@modelcontextprotocol/server-everything')
        ->and($server->envVars()->sole()->value)->toBe('shh')
        ->and(ServerEnv::query()->toBase()->value('value'))->not->toBe('shh');
});

it('keeps an env var value when edited with a blank value', function () {
    $server = McpServer::factory()->container()->create(['team_id' => $this->team->id]);
    ServerSource::factory()->create(['server_id' => $server->id]);
    ServerEnv::create(['server_id' => $server->id, 'key' => 'API_TOKEN', 'value' => 'keep-me']);

    Livewire::test(EditMcpServer::class, ['record' => $server->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($server->envVars()->sole()->value)->toBe('keep-me');
});

it('renders the view page with the endpoint and deploys container servers', function () {
    config(['kontext.runtime.default_driver' => 'fake', 'kontext.runtime.health_check.attempts' => 1]);
    Sleep::fake();
    RuntimeHost::factory()->create();
    Http::fake([FakeDriver::UPSTREAM_URL => Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => ['capabilities' => []]])]);
    $server = McpServer::factory()->container()->create(['team_id' => $this->team->id]);
    ServerSource::factory()->create(['server_id' => $server->id]);

    Livewire::test(ViewMcpServer::class, ['record' => $server->getRouteKey()])
        ->assertSee($server->endpointUrl())
        ->callAction('deploy')
        ->assertNotified();

    expect($server->deployments()->sole()->status)->toBe(DeploymentStatus::Healthy);
});

it('manages tools and runs the test action', function () {
    $server = McpServer::factory()->create(['team_id' => $this->team->id]);
    $tool = Tool::factory()->create(['server_id' => $server->id]);

    Livewire::test(ToolsRelationManager::class, ['ownerRecord' => $server, 'pageClass' => EditMcpServer::class])
        ->assertCanSeeTableRecords([$tool])
        ->callAction(TestAction::make('test')->table($tool), data: ['arguments' => '{"name":"Ada"}'])
        ->assertNotified('Tool result');
});

it('creates tools with a JSON schema and handler config', function () {
    $server = McpServer::factory()->create(['team_id' => $this->team->id]);

    Livewire::test(ToolsRelationManager::class, ['ownerRecord' => $server, 'pageClass' => EditMcpServer::class])
        ->callAction(TestAction::make('create')->table(), data: [
            'name' => 'weather',
            'input_schema' => '{"type":"object","properties":{"city":{"type":"string"}}}',
            'handler_type' => ToolHandler::Http->value,
            'is_enabled' => true,
            'handler_config' => ['method' => 'GET', 'url' => 'https://api.example.com/{{city}}', 'headers' => [], 'body' => null],
        ])
        ->assertHasNoFormErrors();

    $tool = $server->tools()->sole();
    expect($tool->input_schema['properties']['city']['type'])->toBe('string')
        ->and($tool->handler_type)->toBe(ToolHandler::Http)
        ->and($tool->handler_config['url'])->toBe('https://api.example.com/{{city}}');
});

it('issues and revokes api keys from the relation manager', function () {
    $server = McpServer::factory()->create(['team_id' => $this->team->id]);

    Livewire::test(ApiKeysRelationManager::class, ['ownerRecord' => $server, 'pageClass' => EditMcpServer::class])
        ->callAction(TestAction::make('issue')->table(), data: ['name' => 'Claude', 'monthly_quota' => 1000])
        ->assertNotified('API key created');

    $key = ApiKey::sole();
    expect($key->server_id)->toBe($server->id)->and($key->monthly_quota)->toBe(1000);

    Livewire::test(ApiKeysRelationManager::class, ['ownerRecord' => $server, 'pageClass' => EditMcpServer::class])
        ->callAction(TestAction::make('revoke')->table($key));

    expect($key->fresh()->revoked_at)->not->toBeNull();
});

it('shows deployments only for container servers', function () {
    $builtin = McpServer::factory()->create(['team_id' => $this->team->id]);
    $container = McpServer::factory()->container()->create(['team_id' => $this->team->id]);

    expect(DeploymentsRelationManager::canViewForRecord($builtin, ViewMcpServer::class))->toBeFalse()
        ->and(DeploymentsRelationManager::canViewForRecord($container, ViewMcpServer::class))->toBeTrue();

    Livewire::test(DeploymentsRelationManager::class, ['ownerRecord' => $container, 'pageClass' => ViewMcpServer::class])
        ->assertSuccessful();
});

it('lists request logs of the tenant only', function () {
    $mine = RequestLog::factory()->create(['server_id' => McpServer::factory()->create(['team_id' => $this->team->id])->id]);
    $theirs = RequestLog::factory()->create();

    Livewire::test(ListRequestLogs::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);
});

it('lets admins manage docker hosts without exposing secrets', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant(null);

    Livewire::test(CreateRuntimeHost::class)
        ->fillForm([
            'name' => 'docker-1',
            'driver' => 'docker',
            'endpoint' => 'https://docker-1:2376',
            'max_containers' => 20,
            'is_active' => true,
            'credentials' => ['ca_cert' => 'CA', 'client_cert' => 'CERT', 'client_key' => 'KEY'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $host = RuntimeHost::sole();
    expect($host->credentials)->toBe(['ca_cert' => 'CA', 'client_cert' => 'CERT', 'client_key' => 'KEY']);

    Livewire::test(EditRuntimeHost::class, ['record' => $host->getRouteKey()])
        ->assertSchemaStateSet(['credentials.ca_cert' => 'CA', 'credentials.client_key' => null])
        ->fillForm(['name' => 'docker-paris'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($host->fresh())->name->toBe('docker-paris')
        ->credentials->toBe(['ca_cert' => 'CA', 'client_cert' => 'CERT', 'client_key' => 'KEY']);

    Livewire::test(ListRuntimeHosts::class)->assertCanSeeTableRecords([$host]);
});

it('links fly hosts to a platform Fly.io account instead of storing a token', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant(null);
    $account = FlyAccount::withoutEvents(fn () => FlyAccount::factory()->create());

    Livewire::test(CreateRuntimeHost::class)
        ->fillForm(['name' => 'fly-cdg', 'driver' => 'fly', 'fly_account_id' => $account->id, 'region' => 'cdg', 'max_containers' => 20, 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(RuntimeHost::sole())->fly_account_id->toBe($account->id)->credentials->toBe([]);
});
