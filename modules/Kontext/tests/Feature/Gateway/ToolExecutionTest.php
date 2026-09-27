<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Actions\Gateway\CallTool;
use Modules\Kontext\Actions\Gateway\ExecuteHttpTool;
use Modules\Kontext\Actions\Gateway\RenderTemplate;
use Modules\Kontext\Actions\Gateway\ValidateToolArguments;
use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Exceptions\ToolExecutionException;
use Modules\Kontext\Models\Tool;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('renders templates with scalars, arrays and missing values', function () {
    $out = (new RenderTemplate)->handle('Hi {{ name }} ({{meta.age}}) {{tags}} {{missing}}!', [
        'name' => 'Ada',
        'meta' => ['age' => 36],
        'tags' => ['a', 'b'],
    ]);

    expect($out)->toBe('Hi Ada (36) ["a","b"] !');
});

it('applies an encoder to substituted values only', function () {
    expect((new RenderTemplate)->handle('/q/{{term}}?x=1', ['term' => 'a b/c'], 'rawurlencode'))->toBe('/q/a%20b%2Fc?x=1');
});

it('validates required, typed, enum and unknown arguments', function () {
    $schema = [
        'type' => 'object',
        'properties' => [
            'city' => ['type' => 'string'],
            'days' => ['type' => 'integer'],
            'unit' => ['type' => 'string', 'enum' => ['c', 'f']],
        ],
        'required' => ['city'],
        'additionalProperties' => false,
    ];

    (new ValidateToolArguments)->handle($schema, ['city' => 'Paris', 'days' => 3, 'unit' => 'c']);

    try {
        (new ValidateToolArguments)->handle($schema, ['days' => '3', 'unit' => 'k', 'extra' => true]);
        $this->fail('Expected validation to fail.');
    } catch (JsonRpcException $e) {
        expect($e->getCode())->toBe(JsonRpcException::INVALID_PARAMS)
            ->and($e->data['errors'])->toHaveCount(4);
    }
});

it('calls a static tool', function () {
    $tool = Tool::factory()->create();

    $result = (new CallTool)->handle($tool->server, $tool->name, ['name' => 'Ada']);

    expect($result)->toBe(['content' => [['type' => 'text', 'text' => 'Hello Ada!']], 'isError' => false]);
});

it('rejects unknown or disabled tools and invalid arguments', function () {
    $tool = Tool::factory()->create(['is_enabled' => false]);

    expect(fn () => (new CallTool)->handle($tool->server, $tool->name, ['name' => 'x']))->toThrow(JsonRpcException::class, 'Unknown tool');

    $tool->update(['is_enabled' => true]);

    expect(fn () => (new CallTool)->handle($tool->server, $tool->name, []))->toThrow(JsonRpcException::class, 'Invalid tool arguments.');
});

it('executes http tools with url-encoded arguments and returns structured content', function () {
    config(['kontext.http_tools.allow_private_network' => true]);
    Http::fake(['api.example.com/*' => Http::response(['temp' => 21], 200)]);

    $result = (new ExecuteHttpTool)->handle(
        ['method' => 'GET', 'url' => 'https://api.example.com/weather/{{city}}', 'headers' => ['X-Key' => 'secret']],
        ['city' => 'New York'],
    );

    expect($result['isError'])->toBeFalse()
        ->and($result['structuredContent'])->toBe(['temp' => 21])
        ->and($result['content'][0]['text'])->toContain('"temp": 21');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.example.com/weather/New%20York'
        && $request->hasHeader('X-Key', 'secret'));
});

it('sends arguments as json when a write tool has no body template', function () {
    config(['kontext.http_tools.allow_private_network' => true]);
    Http::fake(['*' => Http::response('created', 201)]);

    (new ExecuteHttpTool)->handle(['method' => 'POST', 'url' => 'https://api.example.com/items'], ['name' => 'x']);

    Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->data() === ['name' => 'x']);
});

it('reports upstream http failures as tool errors', function () {
    config(['kontext.http_tools.allow_private_network' => true]);
    Http::fake(['*' => Http::response('boom', 500)]);
    $tool = Tool::factory()->http()->create();

    $result = (new CallTool)->handle($tool->server, $tool->name, ['name' => 'x']);

    expect($result['isError'])->toBeTrue()->and($result['content'][0]['text'])->toBe('boom');
});

it('refuses to reach private, loopback and metadata addresses', function (string $url) {
    Http::fake();

    expect(fn () => (new ExecuteHttpTool)->handle(['url' => $url], []))->toThrow(ToolExecutionException::class);

    Http::assertNothingSent();
})->with([
    'loopback' => 'http://127.0.0.1/admin',
    'metadata' => 'http://169.254.169.254/latest/meta-data',
    'private' => 'http://10.0.0.5/',
    'ipv6 loopback' => 'http://[::1]/',
    'non-http' => 'file:///etc/passwd',
]);

it('turns guard failures into tool errors when called through CallTool', function () {
    $tool = Tool::factory()->http('http://127.0.0.1/{{name}}')->create();

    $result = (new CallTool)->handle($tool->server, $tool->name, ['name' => 'x']);

    expect($result['isError'])->toBeTrue()->and($result['content'][0]['text'])->toContain('private or reserved');
});
