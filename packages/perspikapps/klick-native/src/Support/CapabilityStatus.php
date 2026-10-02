<?php

namespace Perspikapps\KlickNative\Support;

/**
 * Which driver serves a capability, and whether it is degraded (and why).
 */
final readonly class CapabilityStatus
{
    public function __construct(
        public string $capability,
        public string $driver,
        public ?string $degraded = null,
    ) {}

    public function isDegraded(): bool
    {
        return $this->degraded !== null;
    }
}
