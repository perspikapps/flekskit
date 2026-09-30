<?php

namespace Perspikapps\KlickNative\Capabilities\Contracts;

use Perspikapps\KlickNative\Support\DrainResult;
use Perspikapps\KlickNative\Support\LocationOptions;

/**
 * Location streaming modelled on NativePHP's background watch:
 * start a buffered stream, then drain → persist → trim by cursor.
 */
interface LocationProvider extends CapabilityDriver
{
    /**
     * Start (or resume) a buffered location stream and return its id.
     */
    public function start(LocationOptions $options, ?string $id = null): string;

    /**
     * Stop a stream. Buffered fixes survive unless $clearBuffer.
     */
    public function stop(string $id, bool $clearBuffer = false): void;

    /**
     * Id of the stream still running from a previous PHP process, if any.
     */
    public function activeStream(): ?string;

    /**
     * Read fixes buffered after the cursor.
     */
    public function drain(string $id, int $cursor = 0): DrainResult;

    /**
     * Discard buffered fixes before the cursor (only once persisted).
     */
    public function trim(string $id, int $upTo): void;

    /**
     * Whether the stream keeps recording while the app is in the background.
     */
    public function supportsBackground(): bool;

    /**
     * Ask the OS for location permission (result arrives asynchronously).
     */
    public function requestPermission(): void;
}
