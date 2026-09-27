<?php

namespace Modules\Kontext\Actions\Gateway;

use Illuminate\Support\Str;
use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Enums\Runtime;
use Modules\Kontext\Enums\Visibility;
use Modules\Kontext\Models\McpServer;

/**
 * Create an MCP server for a team, deriving a globally unique slug from its name.
 */
class CreateMcpServer
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(int $teamId, array $attributes): McpServer
    {
        $slug = $this->uniqueSlug($attributes['slug'] ?? $attributes['name']);

        return McpServer::create([
            'team_id' => $teamId,
            'name' => $attributes['name'],
            'slug' => $slug,
            'description' => $attributes['description'] ?? null,
            'instructions' => $attributes['instructions'] ?? null,
            'version' => $attributes['version'] ?? '1.0.0',
            'visibility' => $attributes['visibility'] ?? Visibility::Private,
            'auth_mode' => $attributes['auth_mode'] ?? AuthMode::ApiKey,
            'runtime' => $attributes['runtime'] ?? Runtime::Builtin,
            'rate_limit_per_minute' => $attributes['rate_limit_per_minute'] ?? null,
            'is_active' => $attributes['is_active'] ?? true,
        ]);
    }

    protected function uniqueSlug(string $value): string
    {
        $base = Str::slug($value) ?: 'server';
        $slug = $base;
        $suffix = 2;

        while (McpServer::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
