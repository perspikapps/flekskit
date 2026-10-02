<?php

namespace Perspikapps\KlickNative\Capabilities\Contracts;

interface Connectivity extends CapabilityDriver
{
    public function isOnline(): bool;

    /**
     * Whether the connection is metered (cellular / low data mode).
     */
    public function isExpensive(): bool;
}
