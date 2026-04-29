<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Impersonate Permission Seeder
 *
 * This seeder creates the necessary permissions and roles for the impersonate functionality.
 * It follows the Single Responsibility Principle by only handling impersonation-related
 * permissions and the DRY principle by avoiding duplication of permission creation logic.
 *
 * @description Seeder for creating impersonate permissions and assigning them to appropriate roles
 */
class ImpersonateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates the impersonate permission and assigns it to the super-admin role.
     * Follows Laravel best practices for permission seeding and role management.
     */
    public function run(): void
    {
        // Create the impersonate permission if it doesn't exist
        $impersonatePermission = Permission::firstOrCreate([
            'name' => 'impersonate_any_user',
            'guard_name' => 'web',
        ]);

        // Create super-admin role if it doesn't exist
        $superAdminRole = Role::firstOrCreate([
            'name' => config('filament-shield.super_admin.name', 'super-admin'),
            'guard_name' => 'web',
        ]);

        // Assign the impersonate permission to super-admin role
        if (! $superAdminRole->hasPermissionTo($impersonatePermission)) {
            $superAdminRole->givePermissionTo($impersonatePermission);
        }

        $this->command->info('Impersonate permission created and assigned to super-admin role.');
    }
}
