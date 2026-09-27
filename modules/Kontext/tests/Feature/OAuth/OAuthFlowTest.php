<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Kontext\Actions\OAuth\IssueAuthorizationCode;
use Modules\Kontext\Actions\OAuth\RegisterOAuthClient;
use Modules\Kontext\Actions\OAuth\ResolveServerFromResource;
use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Exceptions\OAuthException;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\OAuthClient;
use Modules\Kontext\Models\OAuthToken;
use Tests\TestCase;

use function Modules\Kontext\Tests\rpc;
use function Modules\Kontext\Tests\teamMember;

require_once __DIR__.'/../../Helpers.php';

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    [$this->user, $team] = teamMember();
    $this->server = McpServer::factory()->create(['team_id' => $team->id, 'auth_mode' => AuthMode::OAuth]);
    $this->verifier = Str::random(64);
    $this->challenge = rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '=');
    $this->redirect = 'http://127.0.0.1:33418/callback';
});

/**
 * Register a client, approve consent and return [client_id, code].
 */
function authorize(TestCase $test): array
{
    $clientId = $test->postJson('/oauth/register', [
        'client_name' => 'Claude',
        'redirect_uris' => [$test->redirect],
    ])->assertCreated()->json('client_id');

    $params = [
        'response_type' => 'code',
        'client_id' => $clientId,
        'redirect_uri' => $test->redirect,
        'code_challenge' => $test->challenge,
        'code_challenge_method' => 'S256',
        'resource' => $test->server->endpointUrl(),
        'state' => 'xyz',
    ];

    $test->actingAs($test->user)->get('/kontext/oauth/authorize?'.http_build_query($params))
        ->assertOk()
        ->assertSee('Authorize Claude')
        ->assertSee($test->server->name);

    $location = $test->actingAs($test->user)->post('/kontext/oauth/authorize', $params + ['decision' => 'approve'])
        ->assertRedirect()
        ->headers->get('Location');

    parse_str(parse_url($location, PHP_URL_QUERY), $query);
    expect($location)->toStartWith($test->redirect)->and($query['state'])->toBe('xyz');

    return [$clientId, $query['code']];
}

it('publishes discovery metadata', function () {
    $this->getJson("/.well-known/oauth-protected-resource/mcp/{$this->server->slug}")
        ->assertOk()
        ->assertJsonPath('resource', $this->server->endpointUrl())
        ->assertJsonPath('authorization_servers.0', url('/'));

    $this->getJson('/.well-known/oauth-authorization-server')
        ->assertOk()
        ->assertJsonPath('code_challenge_methods_supported', ['S256'])
        ->assertJsonPath('registration_endpoint', route('kontext.oauth.register'));
});

it('does not publish resource metadata for api-key-only servers', function () {
    $server = McpServer::factory()->create(['auth_mode' => AuthMode::ApiKey]);

    $this->getJson("/.well-known/oauth-protected-resource/mcp/{$server->slug}")->assertNotFound();
});

it('runs the full authorization code + PKCE flow and calls the MCP server with the token', function () {
    [$clientId, $code] = authorize($this);

    $tokens = $this->post('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'code' => $code,
        'code_verifier' => $this->verifier,
        'redirect_uri' => $this->redirect,
        'resource' => $this->server->endpointUrl(),
    ])->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json();

    expect($tokens)->toHaveKeys(['access_token', 'refresh_token', 'expires_in'])->and($tokens['token_type'])->toBe('Bearer');

    $this->postJson("/mcp/{$this->server->slug}", rpc('ping'), ['Authorization' => 'Bearer '.$tokens['access_token']])
        ->assertOk()
        ->assertJsonPath('result', []);

    $refreshed = $this->post('/oauth/token', [
        'grant_type' => 'refresh_token',
        'client_id' => $clientId,
        'refresh_token' => $tokens['refresh_token'],
    ])->assertOk()->json();

    $this->postJson("/mcp/{$this->server->slug}", rpc('ping'), ['Authorization' => 'Bearer '.$tokens['access_token']])
        ->assertUnauthorized();

    $this->post('/oauth/revoke', ['client_id' => $clientId, 'token' => $refreshed['access_token']])->assertOk();

    $this->postJson("/mcp/{$this->server->slug}", rpc('ping'), ['Authorization' => 'Bearer '.$refreshed['access_token']])
        ->assertUnauthorized();
});

it('rejects a wrong PKCE verifier', function () {
    [$clientId, $code] = authorize($this);

    $this->post('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'code' => $code,
        'code_verifier' => Str::random(64),
        'redirect_uri' => $this->redirect,
    ])->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
});

it('revokes issued tokens when an authorization code is replayed', function () {
    [$clientId, $code] = authorize($this);
    $exchange = fn () => $this->post('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'code' => $code,
        'code_verifier' => $this->verifier,
        'redirect_uri' => $this->redirect,
    ]);

    $exchange()->assertOk();
    $exchange()->assertStatus(400)->assertJsonPath('error_description', 'Authorization code already used.');

    expect(OAuthToken::whereNull('revoked_at')->count())->toBe(0);
});

it('redirects with access_denied when the user denies consent', function () {
    $client = OAuthClient::factory()->create(['redirect_uris' => [$this->redirect]]);

    $this->actingAs($this->user)->post('/kontext/oauth/authorize', [
        'client_id' => $client->client_id,
        'redirect_uri' => $this->redirect,
        'resource' => $this->server->endpointUrl(),
        'state' => 's',
        'decision' => 'deny',
    ])->assertRedirect($this->redirect.'?error=access_denied&state=s');
});

it('never redirects to unregistered redirect URIs', function () {
    $client = OAuthClient::factory()->create();

    $this->actingAs($this->user)->get('/kontext/oauth/authorize?'.http_build_query([
        'client_id' => $client->client_id,
        'redirect_uri' => 'https://evil.example/cb',
        'resource' => $this->server->endpointUrl(),
    ]))->assertOk()->assertSee('not registered');
});

it('requires login for the consent screen', function () {
    $this->get('/kontext/oauth/authorize')->assertRedirect();
});

it('validates redirect URIs on registration', function (array $uris, bool $valid) {
    $call = fn () => (new RegisterOAuthClient)->handle(['redirect_uris' => $uris]);

    $valid ? expect($call()['client'])->toBeInstanceOf(OAuthClient::class) : expect($call)->toThrow(OAuthException::class);
})->with([
    'https' => [['https://claude.ai/api/mcp/auth_callback'], true],
    'loopback http' => [['http://localhost:6274/callback'], true],
    'private scheme' => [['cursor://anysphere.cursor-retrieval/oauth/callback'], true],
    'remote http' => [['http://evil.example/cb'], false],
    'javascript' => [['javascript:alert(1)'], false],
    'fragment' => [['https://app.example/cb#x'], false],
    'empty' => [[], false],
]);

it('issues a one-time secret to confidential clients and enforces it', function () {
    ['client' => $client, 'clientSecret' => $secret] = (new RegisterOAuthClient)->handle([
        'redirect_uris' => ['https://app.example/cb'],
        'token_endpoint_auth_method' => 'client_secret_post',
    ]);

    expect($secret)->not->toBeNull()->and($client->secret_hash)->toBe(hash('sha256', $secret));

    $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => $client->client_id, 'client_secret' => 'wrong', 'refresh_token' => 'x'])
        ->assertStatus(401)->assertJsonPath('error', 'invalid_client');
});

it('only lets team members authorise private servers', function () {
    $client = OAuthClient::factory()->create();

    (new IssueAuthorizationCode)->handle($client, User::factory()->create(), $this->server, $client->redirect_uris[0], $this->challenge);
})->throws(OAuthException::class, 'You do not have access to this server.');

it('lets any user authorise public servers', function () {
    $client = OAuthClient::factory()->create();
    $this->server->update(['visibility' => 'public']);

    $code = (new IssueAuthorizationCode)->handle($client, User::factory()->create(), $this->server, $client->redirect_uris[0], $this->challenge);

    expect($code)->toHaveLength(64);
});

it('maps resource indicators to servers', function () {
    expect((new ResolveServerFromResource)->handle($this->server->endpointUrl())->is($this->server))->toBeTrue();
    expect(fn () => (new ResolveServerFromResource)->handle('https://elsewhere.example/api'))->toThrow(OAuthException::class);
});
