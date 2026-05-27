<?php

use App\Models\Team;
use App\Models\User;

return [
    /*
    |--------------------------------------------------------------------------
    | Tenant Configuration
    |--------------------------------------------------------------------------
    |
    | Configure the tenant model and relationships for multi-tenant GitHub App
    | management. This follows the same pattern as Filament Shield.
    |
    */
    'tenant_model' => Team::class,

    /*
    |--------------------------------------------------------------------------
    | Auth Provider Model
    |--------------------------------------------------------------------------
    |
    | Define the user model class that will be used for authentication and
    | ownership of GitHub App installations.
    |
    */
    'auth_provider_model' => [
        'fqcn' => User::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Resource Configuration
    |--------------------------------------------------------------------------
    |
    | Configure the behavior and visibility of GitHub App resources.
    |
    */
    'resources' => [
        'github_app' => [
            'navigation_group' => 'GitHub',
            'navigation_sort' => 10,
            'is_globally_searchable' => true,
            'is_scoped_to_tenant' => false,
        ],
        'github_app_install' => [
            'navigation_group' => 'GitHub',
            'navigation_sort' => 20,
            'is_globally_searchable' => true,
            'is_scoped_to_tenant' => true,
        ],
    ],
];
