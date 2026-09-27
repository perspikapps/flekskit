<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Kontext\Actions\Gateway\BuildClientConfig;
use Modules\Kontext\Actions\Gateway\GetPublicCatalog;
use Modules\Kontext\Actions\Gateway\GetServerUsageStats;
use Modules\Kontext\Actions\Gateway\LogMcpRequest;
use Modules\Kontext\Actions\Gateway\PruneRequestLogs;
use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Enums\RequestStatus;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RequestLog;
use Modules\Kontext\Support\McpContext;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('logs a request with its credential and timing', function () {
    $server = McpServer::factory()->create();

    $log = (new LogMcpRequest)->handle(new McpContext($server, ip: '1.2.3.4'), 'tools/call', 'echo', RequestStatus::Error, -32602, 12);

    expect($log->fresh())
        ->server_id->toBe($server->id)
        ->method->toBe('tools/call')
        ->target->toBe('echo')
        ->status->toBe(RequestStatus::Error)
        ->error_code->toBe(-32602)
        ->duration_ms->toBe(12)
        ->ip->toBe('1.2.3.4');
});

it('computes usage stats for a team, optionally per server', function () {
    $server = McpServer::factory()->create();
    $other = McpServer::factory()->create(['team_id' => $server->team_id]);
    $foreign = McpServer::factory()->create();

    RequestLog::factory()->count(3)->create(['server_id' => $server->id, 'target' => 'echo', 'duration_ms' => 10]);
    RequestLog::factory()->create(['server_id' => $server->id, 'status' => RequestStatus::Error, 'duration_ms' => 100]);
    RequestLog::factory()->create(['server_id' => $other->id, 'method' => 'tools/list', 'target' => null]);
    RequestLog::factory()->create(['server_id' => $foreign->id]);
    RequestLog::factory()->create(['server_id' => $server->id, 'created_at' => now()->subDays(30)]);

    $team = (new GetServerUsageStats)->handle($server->team_id);
    $single = (new GetServerUsageStats)->handle($server->team_id, $server->id);

    expect($team['total'])->toBe(5)
        ->and($team['errors'])->toBe(1)
        ->and($team['error_rate'])->toBe(20.0)
        ->and($team['tool_calls'])->toBe(4)
        ->and($team['top_tool'])->toBe('echo')
        ->and($team['daily'])->toHaveCount(14)
        ->and(array_sum($team['daily']))->toBe(5)
        ->and($single['total'])->toBe(4)
        ->and($single['p95_ms'])->toBe(10);
});

it('prunes logs older than the retention window', function () {
    RequestLog::factory()->create(['created_at' => now()->subDays(40)]);
    RequestLog::factory()->create(['created_at' => now()->subDays(2)]);

    expect((new PruneRequestLogs)->handle(35))->toBe(1)->and(RequestLog::count())->toBe(1);
});

it('lists only public active servers in the catalog and searches them', function () {
    McpServer::factory()->public()->create(['name' => 'Weather', 'description' => 'Forecasts']);
    McpServer::factory()->public()->create(['name' => 'Github helper']);
    McpServer::factory()->create(['name' => 'Private weather']);
    McpServer::factory()->public()->create(['name' => 'Suspended weather', 'is_active' => false]);

    expect((new GetPublicCatalog)->handle()->total())->toBe(2)
        ->and((new GetPublicCatalog)->handle('forecast')->pluck('name')->all())->toBe(['Weather']);
});

it('builds client snippets with a key placeholder only for api-key servers', function () {
    $keyed = McpServer::factory()->create(['slug' => 'keyed']);
    $oauth = McpServer::factory()->create(['slug' => 'oauth', 'auth_mode' => AuthMode::OAuth]);

    $keyedConfig = (new BuildClientConfig)->handle($keyed);
    $oauthConfig = (new BuildClientConfig)->handle($oauth);

    expect($keyedConfig['claude_code']['snippet'])->toContain('claude mcp add --transport http keyed')
        ->toContain('--header "Authorization: Bearer '.BuildClientConfig::KEY_PLACEHOLDER.'"')
        ->and(json_decode($keyedConfig['claude_desktop']['snippet'], true)['mcpServers']['keyed']['url'])->toBe($keyed->endpointUrl())
        ->and($oauthConfig['claude_code']['snippet'])->not->toContain('Authorization')
        ->and(json_decode($oauthConfig['vscode']['snippet'], true)['servers']['oauth'])->toBe(['type' => 'http', 'url' => $oauth->endpointUrl()]);
});
