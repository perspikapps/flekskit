<?php

namespace Perspikapps\KlickNative\Http;

use Illuminate\Http\JsonResponse;
use Perspikapps\KlickNative\Enums\ErrorCode;
use RuntimeException;

/**
 * An error answered with the kit's JSON envelope:
 * {"error": {"code": "...", "message": "...", ...extra}}.
 */
class DeviceApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public readonly ErrorCode $errorCode,
        public readonly int $status,
        string $message = '',
        public readonly array $extra = [],
    ) {
        parent::__construct($message ?: str_replace('_', ' ', ucfirst($errorCode->value)));
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public static function make(ErrorCode $code, int $status, string $message = '', array $extra = []): self
    {
        return new self($code, $status, $message, $extra);
    }

    public function render(): JsonResponse
    {
        return response()->json(['error' => [
            'code' => $this->errorCode->value,
            'message' => $this->getMessage(),
            ...$this->extra,
        ]], $this->status);
    }
}
