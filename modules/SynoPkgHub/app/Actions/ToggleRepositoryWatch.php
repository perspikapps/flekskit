<?php

namespace Modules\SynoPkgHub\Actions;

use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * ToggleRepositoryWatch Action
 *
 * Enables or disables automated webhook-driven imports for a declared
 * repository. Manual "sync now" imports are unaffected either way.
 */
class ToggleRepositoryWatch
{
    public function handle(PackageGitRepository $repository, bool $enabled): PackageGitRepository
    {
        $repository->update(['watch_enabled' => $enabled]);

        return $repository;
    }
}
