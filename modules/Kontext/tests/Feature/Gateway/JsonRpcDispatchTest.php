<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Kontext\Actions\Gateway\GetPrompt;
use Modules\Kontext\Actions\Gateway\HandleJsonRpcMessage;
use Modules\Kontext\Actions\Gateway\ReadResource;
use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Models\McpResource;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\Prompt;
use Modules\Kontext\Models\Tool;
use Tests\TestCase;

use function Modules\Kontext\Tests\rpc;

require_once __DIR__.'/../../Helpers.php';

uses(TestCase::class, RefreshDatabase::class);

it('negotiates the protocol version on initialize', function (?string $requested, string $expected) {
    $server = McpServer::factory()->create(['instructions' => 'Be nice']);

    $result = (new HandleJsonRpcMessage)->handle($server, rpc('initialize', array_filter(['protocolVersion' => $requested])));

    expect($result['protocolVersion'])->toBe($expected)
        ->and($result['serverInfo'])->toBe(['name' => $server->slug, 'title' => $server->name, 'version' => '1.0.0'])
        ->and($result['instructions'])->toBe('Be nice')
        ->and($result['capabilities'])->toHaveKeys(['tools', 'resources', 'prompts']);
})->with([
    'supported' => ['2025-03-26', '2025-03-26'],
    'unsupported' => ['1999-01-01', '2025-06-18'],
    'missing' => [null, '2025-06-18'],
]);

it('lists enabled tools only', function () {
    $server = McpServer::factory()->create();
    Tool::factory()->create(['server_id' => $server->id, 'name' => 'b-tool']);
    Tool::factory()->create(['server_id' => $server->id, 'name' => 'a-tool']);
    Tool::factory()->create(['server_id' => $server->id, 'name' => 'off', 'is_enabled' => false]);

    $tools = (new HandleJsonRpcMessage)->handle($server, rpc('tools/list'))['tools'];

    expect(array_column($tools, 'name'))->toBe(['a-tool', 'b-tool'])
        ->and($tools[0])->toHaveKeys(['name', 'description', 'inputSchema']);
});

it('returns null for notifications and pong for ping', function () {
    $server = McpServer::factory()->create();

    expect((new HandleJsonRpcMessage)->handle($server, rpc('notifications/initialized', id: null)))->toBeNull()
        ->and((new HandleJsonRpcMessage)->handle($server, rpc('ping')))->toBe([]);
});

it('rejects unknown methods and malformed messages', function (array $message, int $code) {
    try {
        (new HandleJsonRpcMessage)->handle(McpServer::factory()->create(), $message);
        $this->fail('Expected a JSON-RPC error.');
    } catch (JsonRpcException $e) {
        expect($e->getCode())->toBe($code);
    }
})->with([
    'unknown method' => [['jsonrpc' => '2.0', 'id' => 1, 'method' => 'sampling/createMessage'], JsonRpcException::METHOD_NOT_FOUND],
    'wrong version' => [['jsonrpc' => '1.0', 'id' => 1, 'method' => 'ping'], JsonRpcException::INVALID_REQUEST],
    'no method' => [['jsonrpc' => '2.0', 'id' => 1], JsonRpcException::INVALID_REQUEST],
]);

it('reads resources and reports missing ones', function () {
    $resource = McpResource::factory()->create(['content' => '# Hello']);

    $result = (new ReadResource)->handle($resource->server, $resource->uri);

    expect($result['contents'][0])->toBe(['uri' => $resource->uri, 'mimeType' => 'text/markdown', 'text' => '# Hello']);
    expect(fn () => (new ReadResource)->handle($resource->server, 'kontext://nope'))
        ->toThrow(JsonRpcException::class, 'Resource not found');
});

it('renders prompts and enforces required arguments', function () {
    $prompt = Prompt::factory()->create();

    $result = (new GetPrompt)->handle($prompt->server, $prompt->name, ['topic' => 'MCP']);

    expect($result['messages'][0])->toBe([
        'role' => 'user',
        'content' => ['type' => 'text', 'text' => 'Write a short summary about MCP.'],
    ]);
    expect(fn () => (new GetPrompt)->handle($prompt->server, $prompt->name, []))
        ->toThrow(JsonRpcException::class, 'Missing required argument: topic');
});

it('extracts log targets from messages', function () {
    expect(HandleJsonRpcMessage::targetOf(rpc('tools/call', ['name' => 'echo'])))->toBe('echo')
        ->and(HandleJsonRpcMessage::targetOf(rpc('resources/read', ['uri' => 'x://y'])))->toBe('x://y')
        ->and(HandleJsonRpcMessage::targetOf(rpc('tools/list')))->toBeNull();
});
