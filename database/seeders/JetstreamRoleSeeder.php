<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Laravel\Jetstream\Jetstream;

class JetstreamRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Jetstream::hasRoles()) {

            collect(Jetstream::$roles)
                ->each(function ($role) {
                    Role::updateOrCreate(
                        ['name' => $role->key],
                        [
                            'name' => $role->key,
                            'description' => isset($role->description)
                                ? $role->description
                                : ucwords(str_replace('_', ' ', $role->key)),
                            'team_id' => null,
                            'guard_name' => 'web',
                        ]
                    );
                });
        }
    }
}
