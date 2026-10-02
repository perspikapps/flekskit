<?php

namespace Perspikapps\KlickNative\Capabilities\Contracts;

/**
 * A concrete implementation of a device capability.
 */
interface CapabilityDriver
{
    /**
     * Short name used to pin the driver in config (e.g. "native", "browser", "fake").
     */
    public static function name(): string;

    /**
     * Whether this driver can serve the capability in the current runtime.
     */
    public static function isSupported(): bool;

    /**
     * Why the driver provides a weaker guarantee than the native one, or null.
     */
    public function degradedReason(): ?string;
}
