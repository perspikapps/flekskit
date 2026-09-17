<?php

/**
 * RepositoryLocked exception
 *
 * @description Thrown when a user reads a repository they have neither been
 *              granted for free nor purchased, and whose tier does not bypass
 *              the slot limit.
 */

namespace Modules\GitKlue\Exceptions;

use RuntimeException;

class RepositoryLocked extends RuntimeException
{
    public function __construct(public readonly string $fullName)
    {
        parent::__construct("GitKlue: repository {$fullName} is locked and needs to be unlocked first.");
    }
}
