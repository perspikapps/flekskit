<?php

declare(strict_types=1);

namespace Perspikapps\LaravelGithubApp\Traits;

use App\Models\User;

/**
 * Global Admin Authorization Trait
 *
 * @description Provides common authorization logic for checking if a user is a global administrator.
 * This trait can be used in policies and other authorization classes to maintain consistent
 * admin checking logic across the GitHub App package.
 */
trait HasGlobalAdminAuthorization
{
    /**
     * Check if the user is a global administrator.
     *
     * This method checks multiple conditions to determine if a user has global admin privileges:
     * - Role-based permissions (admin, super_admin)
     * - Direct properties (is_admin, is_super_admin)
     * - Configurable user model support
     *
     * @param  mixed  $user  The user to check
     *
     * @return bool True if the user is a global administrator
     */
    protected function isGlobalAdmin(mixed $user): bool
    {
        if (! $user) {
            return false;
        }

        // Get the configured user model
        $userModel = config(
            'filament-github-app.auth_provider_model.fqcn',
            config('github-app.auth_provider_model.fqcn', User::class)
        );

        if (! $user instanceof $userModel) {
            return false;
        }

        // Check for role-based permissions (using Spatie Permission or similar)
        if (method_exists($user, 'hasRole')) {
            if ($user->hasRole('admin') || $user->hasRole('super_admin')) {
                return true;
            }
        }

        // Check for direct properties
        if (property_exists($user, 'is_admin') && $user->is_admin) {
            return true;
        }

        if (property_exists($user, 'is_super_admin') && $user->is_super_admin) {
            return true;
        }

        // Check for method-based admin status
        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return false;
    }

    /**
     * Check if the user has any admin-level permissions.
     *
     * This is an alias for isGlobalAdmin for better readability in some contexts.
     *
     * @param  mixed  $user  The user to check
     *
     * @return bool True if the user has admin permissions
     */
    protected function hasAdminPermissions(mixed $user): bool
    {
        return $this->isGlobalAdmin($user);
    }
}
