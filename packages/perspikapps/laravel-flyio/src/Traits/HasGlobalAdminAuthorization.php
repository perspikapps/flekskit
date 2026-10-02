<?php

namespace Perspikapps\LaravelFlyio\Traits;

/**
 * Global administrator detection shared by policies (same rules as
 * laravel-github-app): `admin` / `super_admin` roles, `is_admin` /
 * `is_super_admin` attributes, or `isAdmin()` / `isSuperAdmin()` methods.
 */
trait HasGlobalAdminAuthorization
{
    protected function isGlobalAdmin(mixed $user): bool
    {
        $userModel = config('flyio.auth_provider_model.fqcn', 'App\\Models\\User');

        if (! $user || ! $user instanceof $userModel) {
            return false;
        }

        if (method_exists($user, 'hasRole') && ($user->hasRole('admin') || $user->hasRole('super_admin'))) {
            return true;
        }

        if ($user->getAttribute('is_admin') || $user->getAttribute('is_super_admin')) {
            return true;
        }

        return (method_exists($user, 'isAdmin') && $user->isAdmin())
            || (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin());
    }
}
