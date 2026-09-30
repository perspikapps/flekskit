<?php

namespace Perspikapps\KlickNative\Support;

/**
 * What a FlushOutbox run did.
 */
final class FlushReport
{
    public int $sent = 0;

    public int $retried = 0;

    public int $dead = 0;

    public bool $offline = false;

    public bool $revoked = false;

    public function attempted(): int
    {
        return $this->sent + $this->retried + $this->dead;
    }
}
