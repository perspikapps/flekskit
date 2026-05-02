<?php

use App\Models\Role;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds super-admin role with a description', function () {
    $this->seed(ShieldSeeder::class);

    $superAdminRole = Role::query()
        ->where('name', 'super-admin')
        ->where('guard_name', 'web')
        ->first();

    expect($superAdminRole)
        ->not->toBeNull()
        ->and($superAdminRole->description)
        ->toBe('Super Admin');
});
