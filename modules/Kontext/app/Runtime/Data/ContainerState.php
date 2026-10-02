<?php

namespace Modules\Kontext\Runtime\Data;

/**
 * Observed state of a container.
 *
 * `serviceable` is true when the backend will serve traffic without Kontext
 * intervening: a running container, or a Fly machine stopped by autostop
 * (it restarts on the next request).
 */
final class ContainerState
{
    public function __construct(
        public readonly bool $exists,
        public readonly bool $serviceable,
        public readonly string $status,
        public readonly ?int $exitCode = null,
    ) {}

    public static function missing(): self
    {
        return new self(false, false, 'missing');
    }
}
