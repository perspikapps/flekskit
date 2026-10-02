<?php

namespace Modules\Kontext\Actions\Gateway;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Exceptions\ToolExecutionException;

/**
 * Execute an HTTP-backed tool: render the configured request with the call
 * arguments, send it, and return the response as MCP tool-result content.
 *
 * Config keys: method, url, headers (map), body (template string or null).
 * Arguments are URL-encoded into the URL; a null body on a non-GET request
 * sends the arguments as JSON. Private / loopback targets are refused unless
 * `kontext.http_tools.allow_private_network` is enabled, and redirects are
 * not followed, so tools cannot be used to reach internal services.
 */
class ExecuteHttpTool
{
    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function handle(array $config, array $arguments): array
    {
        $render = new RenderTemplate;
        $method = strtoupper($config['method'] ?? 'GET');
        $url = $render->handle((string) ($config['url'] ?? ''), $arguments, 'rawurlencode');

        $pinned = $this->guardUrl($url);

        $headers = collect((array) ($config['headers'] ?? []))
            ->map(fn ($value) => $render->handle((string) $value, $arguments))
            ->all();

        $request = Http::timeout((int) config('kontext.http_tools.timeout', 15))
            ->withoutRedirecting()
            ->withHeaders($headers)
            ->withUserAgent('Kontext-MCP/1.0')
            // Connect to the address that passed the guard (no DNS rebinding between check and use).
            ->when($pinned, fn ($request) => $request->withOptions(['curl' => [CURLOPT_RESOLVE => [$pinned]]]));

        try {
            $response = match (true) {
                $method === 'GET' || $method === 'DELETE' => $request->send($method, $url, ['query' => []]),
                isset($config['body']) && $config['body'] !== '' => $request
                    ->withBody($render->handle((string) $config['body'], $arguments), $headers['Content-Type'] ?? 'application/json')
                    ->send($method, $url),
                default => $request->send($method, $url, ['json' => $arguments]),
            };
        } catch (ConnectionException $e) {
            throw new ToolExecutionException('Upstream HTTP request failed: '.$e->getMessage());
        }

        $body = substr($response->body(), 0, (int) config('kontext.http_tools.max_response_bytes', 1_000_000));
        $json = json_decode($body, true);

        $result = [
            'content' => [[
                'type' => 'text',
                'text' => is_array($json) ? json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $body,
            ]],
            'isError' => $response->failed(),
        ];

        if (is_array($json) && ! array_is_list($json)) {
            $result['structuredContent'] = $json;
        }

        return $result;
    }

    /**
     * Validate the URL and return a CURLOPT_RESOLVE entry pinning the host to
     * the vetted address (null when no pinning is needed).
     */
    protected function guardUrl(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true) || ! $host) {
            throw new ToolExecutionException('Tool URL must be an absolute http(s) URL.');
        }

        if (config('kontext.http_tools.allow_private_network')) {
            return null;
        }

        $host = trim($host, '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            throw new ToolExecutionException("Could not resolve host {$host}.");
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new ToolExecutionException("Refusing to call private or reserved address {$address}.");
            }
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        return filter_var($host, FILTER_VALIDATE_IP) ? null : "{$host}:{$port}:{$addresses[0]}";
    }
}
