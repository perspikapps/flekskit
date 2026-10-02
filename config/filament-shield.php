<?php

use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;

return [
    'shield_resource' => [
        'slug' => 'roles',
        'show_model_path' => true,
        'cluster' => null,
        'tabs' => [
            'pages' => true,
            'widgets' => true,
            'resources' => true,
            'custom_permissions' => false,
        ],
    ],

    'tenant_model' => 'App\\Models\\Team',

    'auth_provider_model' => 'App\\Models\\User',

    'super_admin' => [
        'enabled' => false,
        'name' => 'super-admin',
        'define_via_gate' => false,
        'intercept_gate' => 'before', // after
        // Grant super-admin to the first user who registers. Off in production so a
        // fresh deployment cannot be claimed by whoever reaches /register first;
        // there, create the admin explicitly instead.
        'assign_to_first_user' => (bool) env('SUPER_ADMIN_FIRST_USER', env('APP_ENV', 'production') !== 'production'),
    ],

    'panel_user' => [
        'enabled' => true,
        'name' => 'app',
    ],

    'permissions' => [
        'separator' => ':',
        'case' => 'pascal',
        'generate' => true,
    ],

    'policies' => [
        'path' => app_path('Policies'),
        'merge' => true,
        'generate' => true,
        'methods' => [
            'viewAny',
            'view',
            'create',
            'update',
            'delete',
            'restore',
            'forceDelete',
            'forceDeleteAny',
            'restoreAny',
            'replicate',
            'reorder',
        ],
        'single_parameter_methods' => [
            'viewAny',
            'create',
            'deleteAny',
            'forceDeleteAny',
            'restoreAny',
            'reorder',
        ],
    ],

    'localization' => [
        'enabled' => false,
        'key' => 'filament-shield::filament-shield.resource_permission_prefixes_labels',
    ],

    'resources' => [
        'subject' => 'model',
        'manage' => [
            RoleResource::class => [
                'viewAny',
                'view',
                'create',
                'update',
                'delete',
            ],
        ],
        'exclude' => [],
    ],

    'pages' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            'Dashboard',
        ],
    ],

    'widgets' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            'AccountWidget',
            'FilamentInfoWidget',
        ],
    ],

    'custom_permissions' => [],

    'discovery' => [
        'discover_all_resources' => true,
        'discover_all_widgets' => true,
        'discover_all_pages' => true,
    ],

    'register_role_policy' => true,

];
