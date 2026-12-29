<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * The role screen saves "Update:Task", while the policies and the seeder used
 * "update_task". Policies now use the role screen's names, so move what the old
 * permissions granted to the new ones.
 */
return new class extends Migration
{
    private const OLD = '/^(view_any|view|create|update|delete_any|delete|force_delete_any|force_delete|restore_any|restore|replicate|reorder)_(task|team|user|role|permission)$/';

    public function up(): void
    {
        $permissions = config('permission.table_names.permissions');
        $pivots = [config('permission.table_names.role_has_permissions'), config('permission.table_names.model_has_permissions')];
        $key = app(PermissionRegistrar::class)->pivotPermission;

        DB::transaction(function () use ($permissions, $pivots, $key) {
            foreach (DB::table($permissions)->get() as $old) {
                $name = preg_replace_callback(self::OLD, fn ($m) => Str::studly($m[1]).':'.Str::studly($m[2]), $old->name);
                $name = preg_replace('/^page_/', 'View:', $name);

                if ($name === $old->name) {
                    continue;
                }

                $new = DB::table($permissions)->where('name', $name)->where('guard_name', $old->guard_name)->value('id');

                if (! $new) {
                    DB::table($permissions)->where('id', $old->id)->update(['name' => $name]);

                    continue;
                }

                foreach ($pivots as $pivot) {
                    $rows = DB::table($pivot)->where($key, $old->id)->get()->map(fn ($row) => [...(array) $row, $key => $new]);
                    DB::table($pivot)->insertOrIgnore($rows->all());
                    DB::table($pivot)->where($key, $old->id)->delete();
                }

                DB::table($permissions)->where('id', $old->id)->delete();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // The old names no longer have any effect, so there is nothing to restore.
    }
};
