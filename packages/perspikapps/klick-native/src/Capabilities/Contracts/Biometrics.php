<?php

namespace Perspikapps\KlickNative\Capabilities\Contracts;

/**
 * Biometric prompt. NativePHP answers asynchronously with a
 * Native\Mobile\Events\Biometric\Completed event carrying the prompt id.
 */
interface Biometrics extends CapabilityDriver
{
    public function isAvailable(): bool;

    /**
     * Show the prompt; returns the correlation id of the pending result.
     */
    public function prompt(?string $id = null): ?string;
}
