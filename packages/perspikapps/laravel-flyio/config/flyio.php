<?php

return [
    /*
    |--------------------------------------------------------------------------
    | API endpoints
    |--------------------------------------------------------------------------
    */
    'api' => [
        'machines' => env('FLYIO_MACHINES_URL', 'https://api.machines.dev/v1'),
        'graphql' => env('FLYIO_GRAPHQL_URL', 'https://api.fly.io/graphql'),
        'logs' => env('FLYIO_LOGS_URL', 'https://api.fly.io/api/v1'),
        'registry' => env('FLYIO_REGISTRY', 'registry.fly.io'),
        'timeout' => (int) env('FLYIO_HTTP_TIMEOUT', 30),
    ],

    'table_names' => [
        'accounts' => 'flyio_accounts',
    ],

    /*
    |--------------------------------------------------------------------------
    | User model used by the authorization helpers
    |--------------------------------------------------------------------------
    */
    'auth_provider_model' => [
        'fqcn' => env('FLYIO_USER_MODEL', 'App\\Models\\User'),
    ],

    /*
    |--------------------------------------------------------------------------
    | BuildKit remote builder
    |--------------------------------------------------------------------------
    | One-shot machine building images from a remote git context and pushing
    | them to the Fly registry.
    */
    'builder' => [
        'image' => env('FLYIO_BUILDER_IMAGE', 'moby/buildkit:v0.16.0'),
        'guest' => ['cpu_kind' => 'performance', 'cpus' => 2, 'memory_mb' => 4096],
        'timeout' => (int) env('FLYIO_BUILD_TIMEOUT', 1200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Machine defaults (MachineConfig)
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'concurrency' => ['type' => 'requests', 'soft_limit' => 50, 'hard_limit' => 100],
        'restart' => ['policy' => 'on-failure', 'max_retries' => 3],
    ],
];
