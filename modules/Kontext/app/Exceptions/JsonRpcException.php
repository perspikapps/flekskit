<?php

namespace Modules\Kontext\Exceptions;

use RuntimeException;

/**
 * A JSON-RPC 2.0 protocol error returned to the MCP client as an `error` member.
 */
class JsonRpcException extends RuntimeException
{
    public const PARSE_ERROR = -32700;

    public const INVALID_REQUEST = -32600;

    public const METHOD_NOT_FOUND = -32601;

    public const INVALID_PARAMS = -32602;

    public const INTERNAL_ERROR = -32603;

    public const RESOURCE_NOT_FOUND = -32002;

    public const UPSTREAM_UNAVAILABLE = -32003;

    /**
     * @param  array<string, mixed>|null  $data
     */
    public function __construct(int $code, string $message, public readonly ?array $data = null)
    {
        parent::__construct($message, $code);
    }

    /**
     * @return array<string, mixed>
     */
    public function toError(): array
    {
        return array_filter([
            'code' => $this->getCode(),
            'message' => $this->getMessage(),
            'data' => $this->data,
        ], fn ($value) => $value !== null);
    }
}
