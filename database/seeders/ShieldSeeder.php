<?php

namespace Database\Seeders;

use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ShieldSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $rolesWithPermissions = '[{"name":"super-admin","guard_name":"web","permissions":["View:Permission","ViewAny:Permission","Create:Permission","Update:Permission","Restore:Permission","RestoreAny:Permission","Replicate:Permission","Reorder:Permission","Delete:Permission","DeleteAny:Permission","ForceDelete:Permission","ForceDeleteAny:Permission","View:Role","ViewAny:Role","Create:Role","Update:Role","Delete:Role","DeleteAny:Role","View:Task","ViewAny:Task","Create:Task","Update:Task","Restore:Task","RestoreAny:Task","Replicate:Task","Reorder:Task","Delete:Task","DeleteAny:Task","ForceDelete:Task","ForceDeleteAny:Task","View:Team","ViewAny:Team","Create:Team","Update:Team","Restore:Team","RestoreAny:Team","Replicate:Team","Reorder:Team","Delete:Team","DeleteAny:Team","ForceDelete:Team","ForceDeleteAny:Team","View:User","ViewAny:User","Create:User","Update:User","Restore:User","RestoreAny:User","Replicate:User","Reorder:User","Delete:User","DeleteAny:User","ForceDelete:User","ForceDeleteAny:User","View:ApiTokens","View:EditProfile"]},{"name":"super-admin","guard_name":"web","permissions":["View:Permission","ViewAny:Permission","Create:Permission","Update:Permission","Restore:Permission","RestoreAny:Permission","Replicate:Permission","Reorder:Permission","Delete:Permission","DeleteAny:Permission","ForceDelete:Permission","ForceDeleteAny:Permission","View:Role","ViewAny:Role","Create:Role","Update:Role","Delete:Role","DeleteAny:Role","View:Task","ViewAny:Task","Create:Task","Update:Task","Restore:Task","RestoreAny:Task","Replicate:Task","Reorder:Task","Delete:Task","DeleteAny:Task","ForceDelete:Task","ForceDeleteAny:Task","View:Team","ViewAny:Team","Create:Team","Update:Team","Restore:Team","RestoreAny:Team","Replicate:Team","Reorder:Team","Delete:Team","DeleteAny:Team","ForceDelete:Team","ForceDeleteAny:Team","View:User","ViewAny:User","Create:User","Update:User","Restore:User","RestoreAny:User","Replicate:User","Reorder:User","Delete:User","DeleteAny:User","ForceDelete:User","ForceDeleteAny:User","View:ApiTokens","View:EditProfile"]}]';
        $directPermissions = '[]';

        static::makeRolesWithPermissions($rolesWithPermissions);
        static::makeDirectPermissions($directPermissions);

        $this->command->info('Shield Seeding Completed.');
    }

    protected static function makeRolesWithPermissions(string $rolesWithPermissions): void
    {
        if (! blank($rolePlusPermissions = json_decode($rolesWithPermissions, true))) {
            /** @var Model $roleModel */
            $roleModel = Utils::getRoleModel();
            /** @var Model $permissionModel */
            $permissionModel = Utils::getPermissionModel();

            foreach ($rolePlusPermissions as $rolePlusPermission) {
                $role = $roleModel::firstOrCreate([
                    'name' => $rolePlusPermission['name'],
                    'guard_name' => $rolePlusPermission['guard_name'],
                ], [
                    'description' => static::formatRoleDescription($rolePlusPermission['name']),
                ]);

                if (! blank($rolePlusPermission['permissions'])) {
                    $permissionModels = collect($rolePlusPermission['permissions'])
                        ->map(fn ($permission) => $permissionModel::firstOrCreate([
                            'name' => $permission,
                            'guard_name' => $rolePlusPermission['guard_name'],
                        ]))
                        ->all();

                    $role->syncPermissions($permissionModels);
                }
            }
        }
    }

    protected static function formatRoleDescription(string $roleName): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $roleName));
    }

    public static function makeDirectPermissions(string $directPermissions): void
    {
        if (! blank($permissions = json_decode($directPermissions, true))) {
            /** @var Model $permissionModel */
            $permissionModel = Utils::getPermissionModel();

            foreach ($permissions as $permission) {
                if ($permissionModel::whereName($permission)->doesntExist()) {
                    $permissionModel::create([
                        'name' => $permission['name'],
                        'guard_name' => $permission['guard_name'],
                    ]);
                }
            }
        }
    }
}
