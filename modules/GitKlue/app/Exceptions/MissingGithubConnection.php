<?php

/**
 * MissingGithubConnection exception
 *
 * @description Thrown when a GitKlue action needs the signed-in user's GitHub
 *              OAuth token but no authorised GithubTarget exists for them.
 */

namespace Modules\GitKlue\Exceptions;

use RuntimeException;

class MissingGithubConnection extends RuntimeException
{
    public static function forUser(int $userId): self
    {
        return new self("GitKlue: user {$userId} has not connected a GitHub account.");
    }
}
