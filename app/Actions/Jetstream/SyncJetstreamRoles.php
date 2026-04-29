<?php

declare(strict_types=1);

namespace App\Actions\Jetstream;

use App\Models\Role;
use Illuminate\Support\Facades\Schema;
use Laravel\Jetstream\Jetstream;

/**
 * Sync Spatie Roles to Jetstream Action
 *
 * This action synchronizes existing Spatie roles from the database with Jetstream roles.
 * It follows the Single Responsibility Principle by only handling role synchronization
 * and the DRY principle by centralizing role sync logic in one place.
 *
 * @description Synchronizes Spatie database roles with Jetstream roles configuration
 *
 * @author tomgrv
 */
class SyncJetstreamRoles
{
    /**
     * Synchronize Spatie database roles with Jetstream roles.
     *
     * This method reads existing Spatie roles from the database and registers
     * them as Jetstream roles, ensuring compatibility between the two systems.
     */
    public function handle(): void
    {
        // Check if the roles table exists and has the description column
        if (! $this->canSyncRoles()) {
            return;
        }

        // Clear existing Jetstream roles to avoid duplicates
        Jetstream::$roles = [];

        // Get all Spatie roles and their permissions
        $spatieRoles = Role::where('guard_name', 'web')
            ->with('permissions')
            ->get();

        // Get tenant model class name from Filament Shield config
        $tenantModel = config('filament-shield.tenant_model', 'App\\Models\\Team');
        $tenantClassName = class_basename($tenantModel);

        // Get all roles ending with the tenant class name (e.g., 'Team')
        $spatieRoles->filter(
            static function ($role) use ($tenantClassName) {
                return str_starts_with($role, $tenantClassName);
            }
        )->each(
            function ($role): void {
                // Ensure the role name ends with the tenant class name
                $this->convertSpatieToJetstreamRole($role);
            }
        );
    }

    /**
     * Check if we can safely sync roles.
     */
    protected function canSyncRoles(): bool
    {
        try {
            // Check if roles table exists and has the necessary columns
            return Schema::hasTable('roles') && Schema::hasColumn('roles', 'description');
        } catch (\Exception $e) {
            // Table doesn't exist or database not ready
            return false;
        }
    }

    /**
     * Convert a Spatie role to a Jetstream role.
     */
    protected function convertSpatieToJetstreamRole(Role $spatieRole): void
    {
        // Get permissions for this role
        $permissions = $spatieRole->permissions->pluck('name')->toArray();

        // Create Jetstream role
        $jetstreamRole = Jetstream::role(
            $spatieRole->name,
            $this->formatRoleName($spatieRole->name),
            $permissions
        );

        // Add description if available
        if ($spatieRole->description) {
            $jetstreamRole->description($spatieRole->description);
        }
    }

    /**
     * Format role name for display.
     */
    protected function formatRoleName(string $roleName): string
    {
        // Convert snake_case or kebab-case to Title Case
        return ucwords(str_replace(['-', '_'], ' ', $roleName));
    }
}
