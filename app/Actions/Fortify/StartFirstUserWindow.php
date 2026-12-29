<?php

namespace App\Actions\Fortify;

/**
 * Record when the instance first booted in production, which starts the
 * window during which the root user can be created from the web.
 */
class StartFirstUserWindow
{
    public const MARKER = 'framework/first-boot';

    public function handle(): void
    {
        if (! app()->isProduction() || file_exists(storage_path(self::MARKER))) {
            return;
        }

        // shortcut: lost if storage is wiped on redeploy, which just restarts the window.
        @touch(storage_path(self::MARKER));
    }
}
