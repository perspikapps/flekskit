<?php

namespace Modules\Kontext\Support;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Models\Deployment;
use Modules\Kontext\Runtime\Fly\FlyMachinesDriver;

/**
 * Minimal Streamable-HTTP MCP client used by Kontext itself to talk to a
 * container upstream (health probes and capability introspection).
 */
class UpstreamClient
{
    protected ?string $sessionId = null;

    protected int $nextId = 1;

    /**
     * @param  array<string, string>  $headers  Extra headers sent with every request
     */
    public function __construct(
        protected string $url,
        protected string $token,
        protected int $timeout = 10,
        protected array $headers = [],
    ) {}

    /**
     * Client for a deployment's upstream, pinned to its own container.
     */
    public static function forDeployment(Deployment $deployment): self
    {
        return new self(
            (string) $deployment->internal_url,
            (string) $deployment->upstream_token,
            headers: $deployment->host?->driver === DriverType::Fly ? FlyMachinesDriver::targetMachineHeaders($deployment) : [],
        );
    }

    /**
     * Run the initialize handshake and return the server's InitializeResult.
     *
     * @return array<string, mixed>
     */
    public function initialize(): array
    {
        $result = $this->request('initialize', [
            'protocolVersion' => config('kontext.protocol_versions.0'),
            'capabilities' => new \stdClass,
            'clientInfo' => ['name' => 'kontext', 'version' => '1.0.0'],
        ]);

        $this->notify('notifications/initialized');

        return $result;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function request(string $method, array $params = []): array
    {
        $id = $this->nextId++;
        $response = $this->send(['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params ?: new \stdClass]);

        if ($response->header('Mcp-Session-Id')) {
            $this->sessionId = $response->header('Mcp-Session-Id');
        }

        if (! $response->successful()) {
            throw new JsonRpcException(JsonRpcException::UPSTREAM_UNAVAILABLE, "Upstream returned HTTP {$response->status()}");
        }

        $message = $this->extractMessage($response, $id);

        if (isset($message['error'])) {
            throw new JsonRpcException((int) ($message['error']['code'] ?? JsonRpcException::INTERNAL_ERROR), (string) ($message['error']['message'] ?? 'Upstream error'));
        }

        return (array) ($message['result'] ?? []);
    }

    /**
     * Terminate the upstream session (frees the bridge's child process).
     */
    public function close(): void
    {
        if ($this->sessionId === null) {
            return;
        }

        try {
            Http::timeout(5)->withToken($this->token)->withHeaders($this->headers + ['Mcp-Session-Id' => $this->sessionId])->delete($this->url);
        } catch (\Throwable) {
            // Best effort: the bridge reaps idle sessions anyway.
        }

        $this->sessionId = null;
    }

    public function notify(string $method): void
    {
        $this->send(['jsonrpc' => '2.0', 'method' => $method]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function send(array $payload): Response
    {
        return Http::timeout($this->timeout)
            ->withToken($this->token)
            ->withHeaders($this->headers + array_filter([
                'Accept' => 'application/json, text/event-stream',
                'MCP-Protocol-Version' => config('kontext.protocol_versions.0'),
                'Mcp-Session-Id' => $this->sessionId,
            ]))
            ->post($this->url, $payload);
    }

    /**
     * Find the JSON-RPC response with the given id in a JSON or SSE body.
     *
     * @return array<string, mixed>
     */
    protected function extractMessage(Response $response, int $id): array
    {
        $contentType = (string) $response->header('Content-Type');

        if (str_contains($contentType, 'text/event-stream')) {
            foreach (SseParser::messages($response->body()) as $message) {
                if (($message['id'] ?? null) === $id) {
                    return $message;
                }
            }

            throw new JsonRpcException(JsonRpcException::UPSTREAM_UNAVAILABLE, 'Upstream stream ended without a response');
        }

        return (array) $response->json();
    }
}
