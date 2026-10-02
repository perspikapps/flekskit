<?php

namespace Modules\Kontext\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Kontext\Actions\Gateway\AuthenticateMcpRequest;
use Modules\Kontext\Actions\Gateway\EnforceRateLimit;
use Modules\Kontext\Actions\Gateway\HandleJsonRpcMessage;
use Modules\Kontext\Actions\Gateway\LogMcpRequest;
use Modules\Kontext\Actions\Gateway\ProxyToUpstream;
use Modules\Kontext\Enums\RequestStatus;
use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Exceptions\McpAuthenticationException;
use Modules\Kontext\Exceptions\RateLimitExceededException;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Support\McpContext;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Streamable-HTTP MCP endpoint (`/mcp/{slug}`).
 *
 * Authentication, rate limiting and metering happen here for every server;
 * built-in servers are then answered in-process while container servers are
 * proxied to their current healthy deployment.
 */
class McpEndpointController extends Controller
{
    public function post(Request $request, McpServer $server): Response
    {
        return $this->guarded($request, $server, function (McpContext $context) use ($request, $server) {
            $payload = json_decode($request->getContent(), true);

            if (! is_array($payload)) {
                return $this->jsonRpc($this->error(null, new JsonRpcException(JsonRpcException::PARSE_ERROR, 'Parse error')), 400);
            }

            $isBatch = array_is_list($payload) && $payload !== [];
            $messages = $isBatch ? $payload : [$payload];

            if ($server->isContainer()) {
                return $this->proxy($request, $server, $context, $messages);
            }

            $responses = [];
            foreach ($messages as $message) {
                $response = $this->dispatch($server, $context, is_array($message) ? $message : []);

                if ($response !== null) {
                    $responses[] = $response;
                }
            }

            if ($responses === []) {
                return response()->noContent(202);
            }

            return $this->jsonRpc($isBatch ? $responses : $responses[0]);
        });
    }

    /**
     * GET opens a server-to-client SSE stream. Built-in servers never send
     * server-initiated messages, so only container servers support it.
     */
    public function get(Request $request, McpServer $server): Response
    {
        return $this->guarded($request, $server, function (McpContext $context) use ($request, $server) {
            if (! $server->isContainer()) {
                return response('', 405, ['Allow' => 'POST']);
            }

            return $this->proxy($request, $server, $context, []);
        });
    }

    /**
     * DELETE terminates a session; only meaningful for stateful container upstreams.
     */
    public function delete(Request $request, McpServer $server): Response
    {
        return $this->guarded($request, $server, function (McpContext $context) use ($request, $server) {
            if (! $server->isContainer()) {
                return response('', 405, ['Allow' => 'POST']);
            }

            return $this->proxy($request, $server, $context, []);
        });
    }

    /**
     * Resolve the credential and apply limits before running the handler.
     *
     * @param  callable(McpContext): Response  $handler
     */
    protected function guarded(Request $request, McpServer $server, callable $handler): Response
    {
        abort_unless($server->is_active, 404);

        try {
            $context = (new AuthenticateMcpRequest)->handle($server, $request->bearerToken(), $request->ip());
            (new EnforceRateLimit)->handle($context);
        } catch (McpAuthenticationException $e) {
            return $this->jsonRpc(
                $this->error(null, new JsonRpcException(-32001, $e->getMessage())),
                401,
                ['WWW-Authenticate' => $e->challenge],
            );
        } catch (RateLimitExceededException $e) {
            return $this->jsonRpc(
                $this->error(null, new JsonRpcException(-32029, $e->getMessage())),
                429,
                ['Retry-After' => (string) max(1, $e->retryAfter)],
            );
        }

        return $handler($context);
    }

    /**
     * Answer one message of a built-in server and meter it.
     *
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>|null
     */
    protected function dispatch(McpServer $server, McpContext $context, array $message): ?array
    {
        $startedAt = hrtime(true);
        $id = $message['id'] ?? null;
        $method = is_string($message['method'] ?? null) ? $message['method'] : 'invalid';
        $status = RequestStatus::Success;
        $errorCode = null;

        try {
            $result = (new HandleJsonRpcMessage)->handle($server, $message);
            $response = $result === null ? null : ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result ?: new \stdClass];

            if (($result['isError'] ?? false) === true) {
                $status = RequestStatus::Error;
            }
        } catch (JsonRpcException $e) {
            $status = RequestStatus::Error;
            $errorCode = $e->getCode();
            $response = $this->error($id, $e);
        } catch (Throwable $e) {
            report($e);
            $status = RequestStatus::Error;
            $errorCode = JsonRpcException::INTERNAL_ERROR;
            $response = $this->error($id, new JsonRpcException(JsonRpcException::INTERNAL_ERROR, 'Internal error'));
        }

        if (! str_starts_with($method, 'notifications/')) {
            (new LogMcpRequest)->handle(
                $context,
                $method,
                HandleJsonRpcMessage::targetOf($message),
                $status,
                $errorCode,
                (int) ((hrtime(true) - $startedAt) / 1_000_000),
            );
        }

        // Notifications never get a response, even when they fail.
        return array_key_exists('id', $message) ? $response : null;
    }

    /**
     * Relay the request to the container and meter the messages it carried.
     *
     * @param  array<int, mixed>  $messages
     */
    protected function proxy(Request $request, McpServer $server, McpContext $context, array $messages): Response
    {
        $startedAt = hrtime(true);
        $deployment = $server->servingDeployment();
        $status = RequestStatus::Success;
        $errorCode = null;

        try {
            if (! $deployment) {
                throw new JsonRpcException(JsonRpcException::UPSTREAM_UNAVAILABLE, 'Server has no healthy deployment.');
            }

            $response = (new ProxyToUpstream)->handle($deployment, $request);

            if ($response->getStatusCode() >= 400) {
                $status = RequestStatus::Error;
            }
        } catch (JsonRpcException $e) {
            $status = RequestStatus::Error;
            $errorCode = $e->getCode();
            $response = $this->jsonRpc($this->error($messages[0]['id'] ?? null, $e), 503);
        }

        $durationMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
        $logged = array_filter($messages, fn ($message) => is_array($message)
            && is_string($message['method'] ?? null)
            && ! str_starts_with($message['method'], 'notifications/'));

        if ($messages === []) {
            $logged = [['method' => strtolower($request->method()).':stream']];
        }

        foreach ($logged as $message) {
            (new LogMcpRequest)->handle($context, $message['method'], HandleJsonRpcMessage::targetOf($message), $status, $errorCode, $durationMs);
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    protected function error(mixed $id, JsonRpcException $e): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => $e->toError()];
    }

    /**
     * @param  array<int|string, mixed>  $body
     * @param  array<string, string>  $headers
     */
    protected function jsonRpc(array $body, int $status = 200, array $headers = []): JsonResponse
    {
        return response()->json($body, $status, $headers, JSON_UNESCAPED_SLASHES);
    }
}
