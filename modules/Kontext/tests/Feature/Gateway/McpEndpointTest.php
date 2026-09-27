<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Enums\RequestStatus;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RequestLog;
use Modules\Kontext\Models\Tool;
use Tests\TestCase;

use function Modules\Kontext\Tests\rpc;
use function Modules\Kontext\Tests\serverWithKey;

require_once __DIR__.'/../../Helpers.php';

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->mcpHeaders = ['Accept' => 'application/json, text/event-stream'];
});

it('challenges unauthenticated requests', function () {
    [$server] = serverWithKey();

    $this->postJson("/mcp/{$server->slug}", rpc('tools/list'), $this->mcpHeaders)
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer realm="kontext"')
        ->assertJsonPath('error.code', -32001);
});

it('serves initialize, tools/list and tools/call for built-in servers and meters them', function () {
    [$server, $token] = serverWithKey();
    $tool = Tool::factory()->create(['server_id' => $server->id, 'name' => 'hello']);
    $headers = $this->mcpHeaders + ['Authorization' => "Bearer {$token}"];

    $this->postJson("/mcp/{$server->slug}", rpc('initialize', ['protocolVersion' => '2025-06-18']), $headers)
        ->assertOk()
        ->assertJsonPath('result.protocolVersion', '2025-06-18')
        ->assertJsonPath('result.serverInfo.name', $server->slug);

    $this->postJson("/mcp/{$server->slug}", rpc('tools/list', id: 2), $headers)
        ->assertOk()
        ->assertJsonPath('id', 2)
        ->assertJsonPath('result.tools.0.name', 'hello');

    $this->postJson("/mcp/{$server->slug}", rpc('tools/call', ['name' => 'hello', 'arguments' => ['name' => 'Ada']], 3), $headers)
        ->assertOk()
        ->assertJsonPath('result.content.0.text', 'Hello Ada!')
        ->assertJsonPath('result.isError', false);

    expect(RequestLog::where('server_id', $server->id)->pluck('method')->all())->toBe(['initialize', 'tools/list', 'tools/call'])
        ->and(RequestLog::where('method', 'tools/call')->first()->target)->toBe($tool->name)
        ->and(RequestLog::whereNotNull('api_key_id')->count())->toBe(3);
});

it('answers batches, skips notifications and returns 202 for notification-only posts', function () {
    $server = McpServer::factory()->open()->create();

    $this->postJson("/mcp/{$server->slug}", [rpc('ping', id: 'a'), rpc('notifications/initialized', id: null), rpc('nope', id: 'b')], $this->mcpHeaders)
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', 'a')
        ->assertJsonPath('1.error.code', -32601);

    $this->postJson("/mcp/{$server->slug}", rpc('notifications/initialized', id: null), $this->mcpHeaders)
        ->assertStatus(202);

    expect(RequestLog::where('status', RequestStatus::Error)->count())->toBe(1);
});

it('returns a parse error for invalid json', function () {
    $server = McpServer::factory()->open()->create();

    $this->call('POST', "/mcp/{$server->slug}", [], [], [], ['CONTENT_TYPE' => 'application/json'], '{nope')
        ->assertStatus(400)
        ->assertJsonPath('error.code', -32700);
});

it('rate limits with 429 and Retry-After', function () {
    $server = McpServer::factory()->open()->create(['rate_limit_per_minute' => 1]);

    $this->postJson("/mcp/{$server->slug}", rpc('ping'), $this->mcpHeaders)->assertOk();
    $this->postJson("/mcp/{$server->slug}", rpc('ping'), $this->mcpHeaders)
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

it('hides inactive servers and refuses SSE streams on built-in servers', function () {
    $inactive = McpServer::factory()->open()->create(['is_active' => false]);
    $builtin = McpServer::factory()->open()->create();

    $this->postJson("/mcp/{$inactive->slug}", rpc('ping'))->assertNotFound();
    $this->get("/mcp/{$builtin->slug}", ['Accept' => 'text/event-stream'])->assertStatus(405)->assertHeader('Allow', 'POST');
});

it('answers 503 for container servers without a healthy deployment', function () {
    $server = McpServer::factory()->open()->container()->create();

    $this->postJson("/mcp/{$server->slug}", rpc('tools/list'), $this->mcpHeaders)
        ->assertStatus(503)
        ->assertJsonPath('error.code', -32003);

    expect(RequestLog::first()->status)->toBe(RequestStatus::Error);
});

it('proxies container servers with the upstream token and relays session headers', function () {
    [$server, $token] = serverWithKey(['runtime' => 'container']);
    $deployment = Deployment::factory()->healthy()->create(['server_id' => $server->id]);

    Http::fake(['kontext-upstream.test/*' => Http::response(
        ['jsonrpc' => '2.0', 'id' => 7, 'result' => ['tools' => [['name' => 'upstream-tool']]]],
        200,
        ['Content-Type' => 'application/json', 'Mcp-Session-Id' => 'sess-1'],
    )]);

    $this->postJson("/mcp/{$server->slug}", rpc('tools/call', ['name' => 'upstream-tool'], 7), $this->mcpHeaders + [
        'Authorization' => "Bearer {$token}",
        'Mcp-Session-Id' => 'sess-1',
    ])
        ->assertOk()
        ->assertHeader('Mcp-Session-Id', 'sess-1')
        ->assertJsonPath('result.tools.0.name', 'upstream-tool');

    Http::assertSent(fn (Request $request) => $request->url() === $deployment->internal_url
        && $request->hasHeader('Authorization', 'Bearer '.$deployment->upstream_token)
        && $request->hasHeader('Mcp-Session-Id', 'sess-1')
        && ! str_contains($request->header('Authorization')[0], $token));

    expect(RequestLog::first())->method->toBe('tools/call')->target->toBe('upstream-tool');
});

it('streams SSE responses from container servers', function () {
    $server = McpServer::factory()->open()->container()->create();
    Deployment::factory()->healthy()->create(['server_id' => $server->id]);

    $sse = "event: message\ndata: {\"jsonrpc\":\"2.0\",\"id\":1,\"result\":{}}\n\n";
    Http::fake(['kontext-upstream.test/*' => Http::response($sse, 200, ['Content-Type' => 'text/event-stream'])]);

    $response = $this->postJson("/mcp/{$server->slug}", rpc('ping'), $this->mcpHeaders);

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('text/event-stream')
        ->and($response->streamedContent())->toBe($sse);
});
