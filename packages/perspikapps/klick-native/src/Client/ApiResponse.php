<?php

namespace Perspikapps\KlickNative\Client;

/**
 * A server response as seen by device code, possibly served from the
 * offline cache.
 */
final readonly class ApiResponse
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public int $status,
        public array $data,
        public bool $fromCache = false,
        public bool $stale = false,
        public bool $replayed = false,
    ) {}
}
