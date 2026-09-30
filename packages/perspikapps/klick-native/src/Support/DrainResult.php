<?php

namespace Perspikapps\KlickNative\Support;

/**
 * Fixes read from a location buffer, plus the cursor to resume from.
 */
final readonly class DrainResult
{
    /**
     * @param  list<Fix>  $fixes
     */
    public function __construct(
        public array $fixes,
        public int $cursor,
    ) {}
}
