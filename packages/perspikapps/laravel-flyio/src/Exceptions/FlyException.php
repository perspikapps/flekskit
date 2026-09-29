<?php

namespace Perspikapps\LaravelFlyio\Exceptions;

use RuntimeException;

/**
 * A Fly.io API call failed, or a Fly operation (build, deletion…) was refused.
 */
class FlyException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null)
    {
        parent::__construct($message);
    }
}
