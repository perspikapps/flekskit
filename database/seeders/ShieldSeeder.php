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

        $rolesWithPermissions = '[{"name":"super-admin","guard_name":"web","permissions":["view_permission","view_any_permission","create_permission","update_permission","restore_permission","restore_any_permission","replicate_permission","reorder_permission","delete_permission","delete_any_permission","force_delete_permission","force_delete_any_permission","view_role","view_any_role","create_role","update_role","delete_role","delete_any_role","view_task","view_any_task","create_task","update_task","restore_task","restore_any_task","replicate_task","reorder_task","delete_task","delete_any_task","force_delete_task","force_delete_any_task","view_team","view_any_team","create_team","update_team","restore_team","restore_any_team","replicate_team","reorder_team","delete_team","delete_any_team","force_delete_team","force_delete_any_team","view_user","view_any_user","create_user","update_user","restore_user","restore_any_user","replicate_user","reorder_user","delete_user","delete_any_user","force_delete_user","force_delete_any_user","page_ApiTokens","page_EditProfile"]},{"name":"super-admin","guard_name":"web","permissions":["view_permission","view_any_permission","create_permission","update_permission","restore_permission","restore_any_permission","replicate_permission","reorder_permission","delete_permission","delete_any_permission","force_delete_permission","force_delete_any_permission","view_role","view_any_role","create_role","update_role","delete_role","delete_any_role","view_task","view_any_task","create_task","update_task","restore_task","restore_any_task","replicate_task","reorder_task","delete_task","delete_any_task","force_delete_task","force_delete_any_task","view_team","view_any_team","create_team","update_team","restore_team","restore_any_team","replicate_team","reorder_team","delete_team","delete_any_team","force_delete_team","force_delete_any_team","view_user","view_any_user","create_user","update_user","restore_user","restore_any_user","replicate_user","reorder_user","delete_user","delete_any_user","force_delete_user","force_delete_any_user","page_ApiTokens","page_EditProfile"]}]';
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
