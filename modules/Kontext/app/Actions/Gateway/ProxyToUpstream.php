<?php

namespace Modules\Kontext\Actions\Gateway;

use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Models\Deployment;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Forward an MCP HTTP request to the container of the server's current
 * deployment, swapping the client credential for the deployment's upstream
 * token, and relay the response (JSON or SSE stream) back to the client.
 */
class ProxyToUpstream
{
    /**
     * Headers relayed from client to upstream and back.
     */
    protected const FORWARDED_HEADERS = ['Accept', 'Content-Type', 'Mcp-Session-Id', 'MCP-Protocol-Version', 'Last-Event-ID'];

    public function handle(Deployment $deployment, Request $request): Response
    {
        $headers = collect(self::FORWARDED_HEADERS)
            ->mapWithKeys(fn (string $name) => [$name => $request->header($name)])
            ->filter()
            ->all();

        try {
            $upstream = Http::withToken((string) $deployment->upstream_token)
                ->withHeaders($headers)
                ->timeout((int) config('kontext.runtime.proxy_timeout', 60))
                ->withOptions(['stream' => true])
                ->withBody($request->getContent(), $request->header('Content-Type', 'application/json'))
                ->send($request->method(), (string) $deployment->internal_url);
        } catch (ConnectionException $e) {
            throw new JsonRpcException(JsonRpcException::UPSTREAM_UNAVAILABLE, 'Upstream MCP server is unreachable.');
        }

        $responseHeaders = collect(['Content-Type', 'Mcp-Session-Id', 'Cache-Control'])
            ->mapWithKeys(fn (string $name) => [$name => $upstream->header($name)])
            ->filter()
            ->all();

        $body = $upstream->toPsrResponse()->getBody();

        if (str_contains((string) $upstream->header('Content-Type'), 'text/event-stream')) {
            return new StreamedResponse(function () use ($body) {
                while (! $body->eof()) {
                    echo $body->read(8192);

                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }
            }, $upstream->status(), $responseHeaders + ['X-Accel-Buffering' => 'no']);
        }

        return new Response(Utils::copyToString($body), $upstream->status(), $responseHeaders);
    }
}
