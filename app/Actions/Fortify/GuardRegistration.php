<?php

namespace App\Actions\Fortify;

use App\Models\TeamInvitation;
use App\Models\User;

/**
 * Production registration rules: the root user within the first-boot window,
 * everyone else only with a team invitation. Other environments are open.
 */
class GuardRegistration
{
    /**
     * @return string|null The reason registration is refused, or null when allowed.
     */
    public function handle(string $email): ?string
    {
        if (! app()->isProduction()) {
            return null;
        }

        if (User::exists()) {
            return TeamInvitation::where('email', $email)->exists()
                ? null
                : __('Registration is by invitation only.');
        }

        $minutes = (int) config('app.first_user_window');

        if ($minutes <= 0) {
            return null;
        }

        $marker = storage_path(StartFirstUserWindow::MARKER);

        // The marker should exist since boot; start the window now if it does not.
        app(StartFirstUserWindow::class)->handle();
        clearstatcache(true, $marker);
        $startedAt = @filemtime($marker);

        // Fail closed when the window cannot be measured (e.g. read-only storage).
        if (! $startedAt || time() - $startedAt > $minutes * 60) {
            return __('The setup window has expired. Create the root user with `php artisan admin:reset`.');
        }

        return null;
    }
}
