<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Models\McpServer;

/**
 * Ready-to-paste connection snippets for popular MCP clients.
 *
 * API-key servers get an Authorization header placeholder; OAuth-only and
 * open servers are added by URL alone (clients discover OAuth themselves).
 */
class BuildClientConfig
{
    public const KEY_PLACEHOLDER = '<YOUR_KONTEXT_API_KEY>';

    /**
     * @return array<string, array{label: string, language: string, snippet: string}>
     */
    public function handle(McpServer $server): array
    {
        $url = $server->endpointUrl();
        $slug = $server->slug;
        $usesKeyHeader = in_array($server->auth_mode, [AuthMode::ApiKey, AuthMode::ApiKeyOrOAuth], true);
        $headers = $usesKeyHeader ? ['Authorization' => 'Bearer '.self::KEY_PLACEHOLDER] : null;

        $json = fn (array $data) => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return [
            'claude_code' => [
                'label' => 'Claude Code',
                'language' => 'bash',
                'snippet' => "claude mcp add --transport http {$slug} {$url}"
                    .($usesKeyHeader ? ' --header "Authorization: Bearer '.self::KEY_PLACEHOLDER.'"' : ''),
            ],
            'claude_desktop' => [
                'label' => 'Claude Desktop / Cursor (mcp.json)',
                'language' => 'json',
                'snippet' => $json(['mcpServers' => [$slug => array_filter(['url' => $url, 'headers' => $headers])]]),
            ],
            'vscode' => [
                'label' => 'VS Code (.vscode/mcp.json)',
                'language' => 'json',
                'snippet' => $json(['servers' => [$slug => array_filter(['type' => 'http', 'url' => $url, 'headers' => $headers])]]),
            ],
            'curl' => [
                'label' => 'cURL',
                'language' => 'bash',
                'snippet' => "curl -X POST {$url} \\\n  -H 'Content-Type: application/json' \\\n  -H 'Accept: application/json, text/event-stream' \\\n"
                    .($usesKeyHeader ? "  -H 'Authorization: Bearer ".self::KEY_PLACEHOLDER."' \\\n" : '')
                    ."  -d '{\"jsonrpc\":\"2.0\",\"id\":1,\"method\":\"tools/list\"}'",
            ],
        ];
    }
}
