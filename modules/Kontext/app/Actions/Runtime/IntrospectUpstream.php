<?php

namespace Modules\Kontext\Actions\Runtime;

use Modules\Kontext\Enums\ToolHandler;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Support\UpstreamClient;
use Throwable;

/**
 * Cache the tools / resources / prompts a container exposes, so the catalog
 * and the Filament UI can show them without a round-trip to the container.
 */
class IntrospectUpstream
{
    /**
     * @return array{tools: int, resources: int, prompts: int}
     */
    public function handle(Deployment $deployment): array
    {
        $server = $deployment->server;
        $client = new UpstreamClient((string) $deployment->internal_url, (string) $deployment->upstream_token);
        $capabilities = (array) ($client->initialize()['capabilities'] ?? []);

        try {
            $tools = isset($capabilities['tools']) ? $this->paginate($client, 'tools/list', 'tools') : [];
            $resources = isset($capabilities['resources']) ? $this->paginate($client, 'resources/list', 'resources') : [];
            $prompts = isset($capabilities['prompts']) ? $this->paginate($client, 'prompts/list', 'prompts') : [];
        } finally {
            $client->close();
        }

        $server->tools()->whereNotIn('name', array_column($tools, 'name'))->delete();
        foreach ($tools as $tool) {
            $server->tools()->updateOrCreate(['name' => $tool['name']], [
                'title' => $tool['title'] ?? $tool['annotations']['title'] ?? null,
                'description' => $tool['description'] ?? null,
                'input_schema' => $tool['inputSchema'] ?? null,
                'annotations' => $tool['annotations'] ?? null,
                'handler_type' => ToolHandler::Upstream,
                'handler_config' => [],
                'is_enabled' => true,
            ]);
        }

        $server->resources()->where('is_upstream', true)->whereNotIn('uri', array_column($resources, 'uri'))->delete();
        foreach ($resources as $resource) {
            $server->resources()->updateOrCreate(['uri' => $resource['uri']], [
                'name' => $resource['name'] ?? $resource['uri'],
                'description' => $resource['description'] ?? null,
                'mime_type' => $resource['mimeType'] ?? 'text/plain',
                'is_upstream' => true,
            ]);
        }

        $server->prompts()->where('is_upstream', true)->whereNotIn('name', array_column($prompts, 'name'))->delete();
        foreach ($prompts as $prompt) {
            $server->prompts()->updateOrCreate(['name' => $prompt['name']], [
                'description' => $prompt['description'] ?? null,
                'arguments' => $prompt['arguments'] ?? [],
                'is_upstream' => true,
            ]);
        }

        return ['tools' => count($tools), 'resources' => count($resources), 'prompts' => count($prompts)];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function paginate(UpstreamClient $client, string $method, string $key): array
    {
        $items = [];
        $cursor = null;

        try {
            do {
                $page = $client->request($method, $cursor ? ['cursor' => $cursor] : []);
                array_push($items, ...array_filter((array) ($page[$key] ?? []), 'is_array'));
                $cursor = $page['nextCursor'] ?? null;
            } while ($cursor && count($items) < 1000);
        } catch (Throwable $e) {
            report($e);
        }

        return $items;
    }
}
