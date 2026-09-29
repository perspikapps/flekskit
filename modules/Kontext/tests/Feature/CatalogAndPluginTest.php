<?php

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource;
use Modules\Kontext\Filament\Clusters\Kontext;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\Tool;
use Perspikapps\FilamentFlyio\Pages\FlyTokenPage;
use Perspikapps\FilamentFlyio\Resources\Admin\FlyAccountResource as AdminFlyAccountResource;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

it('renders the public catalog without private servers', function () {
    McpServer::factory()->public()->create(['name' => 'Public Weather']);
    McpServer::factory()->create(['name' => 'Secret Stuff']);

    $this->get('/kontext')->assertOk()->assertSee('Public Weather')->assertDontSee('Secret Stuff');
    $this->get('/kontext?q=nothing-matches')->assertOk()->assertSee('No public servers');
});

it('shows a public server with its tools and connection snippets', function () {
    $server = McpServer::factory()->public()->create();
    Tool::factory()->create(['server_id' => $server->id, 'name' => 'forecast']);

    $this->get("/kontext/servers/{$server->slug}")
        ->assertOk()
        ->assertSee($server->endpointUrl())
        ->assertSee('forecast')
        ->assertSee('claude mcp add --transport http');
});

it('404s private and inactive servers in the catalog', function () {
    $private = McpServer::factory()->create();
    $inactive = McpServer::factory()->public()->create(['is_active' => false]);

    $this->get("/kontext/servers/{$private->slug}")->assertNotFound();
    $this->get("/kontext/servers/{$inactive->slug}")->assertNotFound();
});

it('registers the tenant cluster on the app panel only', function () {
    expect(Filament::getPanel('app')->getClusters())->toContain(Kontext::class)
        ->and(Filament::getPanel('app')->getResources())->toContain(McpServerResource::class)
        ->and(Filament::getPanel('app')->getPages())->toContain(FlyTokenPage::class)
        ->and(Filament::getPanel('app')->getResources())->not->toContain(AdminFlyAccountResource::class)
        ->and(Filament::getPanel('admin')->getResources())->toContain(AdminFlyAccountResource::class)
        ->and(Filament::getPanel('admin')->getPages())->not->toContain(FlyTokenPage::class)
        ->and(Filament::getPanel('admin')->getClusters())->not->toContain(Kontext::class)
        ->and(Filament::getPanel('admin')->getResources())->not->toContain(McpServerResource::class);
});

it('registers operator resources on the admin panel', function () {
    expect(Filament::getPanel('admin')->getResources())->toContain(RuntimeHostResource::class)
        ->and(Filament::getPanel('app')->getResources())->not->toContain(RuntimeHostResource::class);
});
