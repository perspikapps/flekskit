<?php

namespace Perspikapps\LaravelFlyio\Builds;

final class BuildResult
{
    public function __construct(
        public readonly string $image,
        public readonly int $exitCode,
        public readonly string $logs,
    ) {}
}
