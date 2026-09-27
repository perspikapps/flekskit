<?php

namespace Modules\Kontext\Tests;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Kontext\Models\ApiKey;
use Modules\Kontext\Models\McpServer;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * Create a server with a known API key.
 *
 * @param  array<string, mixed>  $attributes
 * @return array{0: McpServer, 1: string}
 */
function serverWithKey(array $attributes = []): array
{
    $server = McpServer::factory()->create($attributes);
    $token = 'kx_'.str_repeat('a', 40);
    ApiKey::factory()->withPlainToken($token)->create(['team_id' => $server->team_id, 'server_id' => $server->id]);

    return [$server, $token];
}

/**
 * A user who owns (and belongs to) a fresh team.
 *
 * @return array{0: User, 1: Team}
 */
function teamMember(): array
{
    $user = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $user->id]);

    return [$user->fresh(), $team];
}

/**
 * JSON-RPC request body.
 *
 * @param  array<string, mixed>  $params
 * @return array<string, mixed>
 */
function rpc(string $method, array $params = [], int|string|null $id = 1): array
{
    return array_filter([
        'jsonrpc' => '2.0',
        'id' => $id,
        'method' => $method,
        'params' => $params ?: null,
    ], fn ($value) => $value !== null);
}

/**
 * A GitHub App + installation + repository wired like laravel-github-app
 * would after an installation webhook, with a real RSA key for JWT signing.
 */
function githubRepository(string $fullName = 'acme/weather-mcp'): GithubRepository
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $pem);

    DB::table('github_apps')->insert(['id' => 101, 'name' => 'Kontext', 'slug' => 'kontext', 'private_key' => Crypt::encryptString($pem), 'created_at' => now(), 'updated_at' => now()]);
    DB::table('github_targets')->insert(['id' => 202, 'app_id' => 101, 'github_target_login' => 'acme', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('github_installations')->insert(['id' => 303, 'target_id' => 202, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

    return GithubRepository::create([
        'installation_id' => 303,
        'full_name' => $fullName,
        'name' => explode('/', $fullName)[1],
        'url' => "https://github.com/{$fullName}",
    ]);
}
