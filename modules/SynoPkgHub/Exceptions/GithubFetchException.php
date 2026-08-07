<?php

namespace Modules\SynoPkgHub\Exceptions;

use Exception;

/**
 * Thrown when fetching release data from the GitHub API fails, or when a
 * repository's URL cannot be parsed into an owner/name path. Callers turn
 * this into user-facing feedback (a Filament Notification); Actions never
 * touch the UI directly.
 */
class GithubFetchException extends Exception {}
