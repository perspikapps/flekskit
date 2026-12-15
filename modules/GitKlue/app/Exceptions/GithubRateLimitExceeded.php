<?php

/**
 * GithubRateLimitExceeded exception
 *
 * @description Thrown when GitHub refuses a request because the user's rate
 *              limit is exhausted. Carries the reset timestamp so the UI can
 *              tell the user when access returns.
 */

namespace Modules\GitKlue\Exceptions;

use Carbon\CarbonImmutable;
use RuntimeException;

class GithubRateLimitExceeded extends RuntimeException
{
    public function __construct(
        public readonly ?CarbonImmutable $resetsAt = null,
        public readonly int $limit = 0,
    ) {
        $when = $resetsAt?->toDateTimeString() ?? 'shortly';

        parent::__construct("GitKlue: GitHub API rate limit reached, resets at {$when}.");
    }
}
